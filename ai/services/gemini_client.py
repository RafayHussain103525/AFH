"""Async Gemini client — generate, stream, embed with a model failover chain.

Model cooldowns, per-minute request limits and the embedding cache live in
Valkey, so several FastAPI workers and the job worker share the same state.
"""
from __future__ import annotations

import asyncio
import hashlib
import json
import logging
import random
import time
from typing import AsyncIterator

import httpx

from config import settings
from rate_limit import wait_slot
from redis_client import get_redis, key as rkey

log = logging.getLogger("afh.gemini")

KEY = settings.GEMINI_API_KEY
BASE = "https://generativelanguage.googleapis.com/v1beta"

MODEL = settings.GEMINI_MODEL
FALLBACK_MODELS = settings.GEMINI_FALLBACK_MODELS
EMBED_MODEL = settings.GEMINI_EMBED_MODEL
EMBED_DIM = settings.EMBED_DIM
COOL_MS = settings.MODEL_COOLDOWN_MS

_NO_THINKING_KEY = rkey("gemini", "no_thinking")


class QuotaError(Exception):
    pass


class ModelUnavailableError(Exception):
    pass


class FatalError(Exception):
    pass


_last_model: str | None = None


def chain() -> list[str]:
    return [MODEL] + [m for m in FALLBACK_MODELS if m != MODEL]


def last_used_model() -> str | None:
    return _last_model


def _cooldown_key(model: str) -> str:
    return rkey("gemini", "cooldown", model)


async def _cooldown_ms(model: str) -> int:
    redis = await get_redis()
    pttl = await redis.pttl(_cooldown_key(model))
    return int(pttl) if pttl and pttl > 0 else 0


async def _cool(model: str, ms: int) -> None:
    redis = await get_redis()
    await redis.set(_cooldown_key(model), "1", px=max(1, int(ms)))


async def _clear_cooldown(model: str) -> None:
    redis = await get_redis()
    await redis.delete(_cooldown_key(model))


async def _no_thinking(model: str) -> bool:
    redis = await get_redis()
    return bool(await redis.sismember(_NO_THINKING_KEY, model))


async def _mark_no_thinking(model: str) -> None:
    redis = await get_redis()
    await redis.sadd(_NO_THINKING_KEY, model)


async def model_status() -> list[dict]:
    out = []
    for model in chain():
        retry_ms = await _cooldown_ms(model)
        out.append({"model": model, "ready": retry_ms <= 0, "retryInMs": max(0, retry_ms)})
    return out


async def _wait_gen() -> None:
    await wait_slot("gemini:gen", settings.GEN_RPM, 60)


async def _wait_embed() -> None:
    await wait_slot("gemini:embed", settings.EMBED_RPM, 60)


def _body(prompt: str, system: str | None = None, temperature: float = 0.3,
          max_tokens: int = 1024, json_mode: bool = False, thinking: int = 0) -> dict:
    gc: dict = {"temperature": temperature, "maxOutputTokens": max_tokens,
                "thinkingConfig": {"thinkingBudget": thinking}}
    if json_mode:
        gc["responseMimeType"] = "application/json"
    b: dict = {"contents": [{"role": "user", "parts": [{"text": prompt}]}], "generationConfig": gc}
    if system:
        b["systemInstruction"] = {"parts": [{"text": system}]}
    return b


async def _post_model(client: httpx.AsyncClient, model: str, suffix: str, payload: dict,
                      retries: int = 2, stream: bool = False) -> httpx.Response:
    last_err: Exception | None = None
    if payload.get("generationConfig", {}).get("thinkingConfig") and await _no_thinking(model):
        payload["generationConfig"].pop("thinkingConfig", None)

    for attempt in range(retries + 1):
        try:
            req = client.build_request(
                "POST", f"{BASE}/models/{model}{suffix}",
                headers={"Content-Type": "application/json", "x-goog-api-key": KEY},
                json=payload, timeout=60,
            )
            # stream=True keeps the SSE body unread so tokens reach the browser
            # live (client.post() would buffer the whole answer first).
            res = await client.send(req, stream=stream)
        except Exception as e:  # network
            last_err = RuntimeError(f"network: {e}")
            if attempt == retries:
                break
            await asyncio.sleep(0.7 * 2 ** attempt)
            continue

        if res.status_code == 200:
            return res
        await res.aread()  # error bodies are small; required when stream=True
        text = res.text

        if res.status_code == 400 and ("API key not valid" in text or "API_KEY_INVALID" in text):
            raise FatalError("GEMINI_API_KEY is invalid")
        if res.status_code == 400 and payload.get("generationConfig", {}).get("thinkingConfig"):
            await _mark_no_thinking(model)
            payload["generationConfig"].pop("thinkingConfig", None)
            log.info("%s rejects thinkingConfig — retrying without it", model)
            last_err = RuntimeError(f"{model}: thinkingConfig rejected")
            continue
        if res.status_code == 403 and ("PERMISSION_DENIED" in text or "not enabled" in text):
            raise FatalError(f"Gemini access denied: {text[:120]}")
        if res.status_code == 404 or "is not found" in text or "is not supported" in text or "not available" in text:
            raise ModelUnavailableError(f"{model}: not available for this key")
        if res.status_code == 429:
            if "per day" in text or "daily limit" in text:
                raise QuotaError(f"{model}: daily quota exhausted")
            last_err = QuotaError(f"{model}: rate limited")
            if attempt == retries:
                break
            await asyncio.sleep(min(2.0 * 2 ** attempt, 20) + random.random() * 0.4)
            continue
        if res.status_code >= 500:
            last_err = RuntimeError(f"{model}: HTTP {res.status_code}")
            if attempt == retries:
                break
            await asyncio.sleep(0.9 * 2 ** attempt + random.random() * 0.25)
            continue
        raise RuntimeError(f"{model}: HTTP {res.status_code} — {text[:200]}")
    raise last_err or RuntimeError(f"{model}: request failed")


async def _with_model(fn):
    global _last_model
    if not KEY:
        raise FatalError("GEMINI_API_KEY is not set")
    tried = []
    for model in chain():
        if await _cooldown_ms(model) > 0:
            tried.append(f"{model} (cooling)")
            continue
        try:
            out = await fn(model)
            _last_model = model
            await _clear_cooldown(model)
            return out
        except FatalError:
            raise
        except ModelUnavailableError:
            await _cool(model, 24 * 3600_000)
            tried.append(model)
        except QuotaError:
            await _cool(model, COOL_MS)
            tried.append(model)
        except Exception as e:
            await _cool(model, 60_000)
            tried.append(f"{model}: {str(e)[:80]}")
    err = RuntimeError(f"NO_MODEL: {' | '.join(tried) or 'no models configured'}")
    err.code = "NO_MODEL"  # type: ignore[attr-defined]
    raise err


async def generate(prompt: str, **opts) -> str:
    await _wait_gen()

    async def run(model: str) -> str:
        async with httpx.AsyncClient() as client:
            res = await _post_model(client, model, ":generateContent", _body(prompt, **opts))
            data = res.json()
            parts = (data.get("candidates") or [{}])[0].get("content", {}).get("parts") or []
            return "".join(p.get("text", "") for p in parts).strip()

    return await _with_model(run)


async def generate_json(prompt: str, **opts):
    params = {"max_tokens": 2048, "json_mode": True, "temperature": 0.0, **opts}
    raw = await generate(prompt, **params)
    try:
        return json.loads(raw)
    except Exception:
        i, j = raw.find("{"), raw.rfind("}")
        if i >= 0 and j > i:
            try:
                return json.loads(raw[i:j + 1])
            except Exception:
                return None
    return None


async def generate_stream(prompt: str, **opts) -> AsyncIterator[str]:
    """Async generator of text deltas (SSE from Gemini)."""
    await _wait_gen()
    client = httpx.AsyncClient(timeout=httpx.Timeout(90, connect=10))
    try:
        res = await _with_model(lambda m: _post_model(client, m, ":streamGenerateContent?alt=sse", _body(prompt, **opts), stream=True))
        buffer = ""
        async for chunk in res.aiter_text():
            buffer += chunk
            lines = buffer.split("\n")
            buffer = lines.pop() or ""
            for line in lines:
                if not line.startswith("data:"):
                    continue
                payload = line[5:].strip()
                if not payload or payload == "[DONE]":
                    continue
                try:
                    data = json.loads(payload)
                except Exception:
                    continue
                parts = (data.get("candidates") or [{}])[0].get("content", {}).get("parts") or []
                for p in parts:
                    if p.get("text"):
                        yield p["text"]
    finally:
        await client.aclose()


def _cache_key(text: str, task: str) -> str:
    return hashlib.sha1((task + "\x00" + str(text)[:8000]).encode()).hexdigest()


def _cache_redis_key(key: str) -> str:
    return rkey("embed", key)


async def _cache_get_many(keys: list[str]) -> list[str | None]:
    if not keys:
        return []
    redis = await get_redis()
    return list(await redis.mget([_cache_redis_key(k) for k in keys]))


async def _cache_set_many(pairs: list[tuple[str, list[float]]]) -> None:
    if not pairs:
        return
    redis = await get_redis()
    ttl = max(60, settings.EMBED_CACHE_TTL)
    pipe = redis.pipeline()
    for k, vec in pairs:
        pipe.set(_cache_redis_key(k), json.dumps(vec), ex=ttl)
    await pipe.execute()


async def embed(texts: list[str], task_type: str = "RETRIEVAL_DOCUMENT") -> list[list[float]]:
    """Embed texts with a shared Valkey cache.

    No process-wide lock here: the cache is atomic in Valkey, and holding a
    lock across the RPM waits used to block chat-query embeddings behind long
    document-ingestion batches. Duplicate concurrent work is harmless.
    """
    if not KEY:
        raise FatalError("GEMINI_API_KEY is not set")
    keys = [_cache_key(t, task_type) for t in texts]
    cached = await _cache_get_many(keys)
    out: list = [None] * len(texts)
    missing = []
    for i, raw in enumerate(cached):
        if raw:
            try:
                out[i] = json.loads(raw)
                continue
            except Exception:
                pass
        missing.append(i)
    if not missing:
        return out

    batch = 50
    for start in range(0, len(missing), batch):
        idx = missing[start:start + batch]
        await _wait_embed()
        payload = {"requests": [
            {"model": f"models/{EMBED_MODEL}",
             "content": {"parts": [{"text": str(texts[i])[:8000]}]},
             "taskType": task_type, "outputDimensionality": EMBED_DIM}
            for i in idx
        ]}
        async with httpx.AsyncClient() as client:
            res = await _post_model(client, EMBED_MODEL, ":batchEmbedContents", payload, retries=5)
        vectors = res.json().get("embeddings", [])
        if len(vectors) != len(idx):
            raise RuntimeError(f"embedding count mismatch ({len(vectors)}/{len(idx)})")
        pairs = []
        for j, entry in enumerate(vectors):
            clean = [round(v, 6) for v in entry["values"]]
            out[idx[j]] = clean
            pairs.append((keys[idx[j]], clean))
        await _cache_set_many(pairs)
        await asyncio.sleep(0.3)
    return out
