/**
 * Thin Gemini client — generate, stream, embed.
 * Ported from ai_lead_system/backend/services/gemini_client.py (google-genai SDK → REST).
 *
 * Reliability model:
 *   1. Try GEMINI_MODEL.
 *   2. On a quota / retired-model / 5xx error, cool that model down and try the
 *      next entry in GEMINI_FALLBACK_MODELS.
 *   3. Only when every model is cooling does the caller get a NO_MODEL error —
 *      and the RAG layer answers from retrieved text instead of failing.
 */

import { readFileSync, writeFileSync } from "node:fs";
import { createHash } from "node:crypto";

const KEY = process.env.GEMINI_API_KEY || "";
const BASE = "https://generativelanguage.googleapis.com/v1beta";

export const MODEL = process.env.GEMINI_MODEL || "gemini-3.5-flash";
export const FALLBACK_MODELS = (
  process.env.GEMINI_FALLBACK_MODELS ??
  "gemini-2.5-flash,gemini-2.0-flash,gemini-1.5-flash,gemini-flash-latest"
)
  .split(",")
  .map((s) => s.trim())
  .filter(Boolean);
export const EMBED_MODEL = process.env.GEMINI_EMBED_MODEL || "gemini-embedding-001";
export const EMBED_DIM = Number(process.env.EMBED_DIM || 768);

/* ---------------- errors ---------------- */

/** Model is out of quota (daily cap or sustained rate limit). */
export class QuotaError extends Error {}
/** Model name does not exist for this key (retired / not enabled). */
export class ModelUnavailableError extends Error {}
/** Nothing a different model can fix — bad key, malformed request. */
export class FatalError extends Error {}

/* ---------------- model chain ---------------- */

const COOL_MS = Number(process.env.MODEL_COOLDOWN_MS || 10 * 60_000);
const cooldowns = new Map();
/** Some models reject generationConfig.thinkingConfig with a 400 — remember which. */
const noThinking = new Set();
let lastModel = null;

const chain = () => [MODEL, ...FALLBACK_MODELS.filter((m) => m !== MODEL)];

export function lastUsedModel() {
  return lastModel;
}

export function modelStatus() {
  const now = Date.now();
  return chain().map((model) => {
    const until = cooldowns.get(model) || 0;
    return { model, ready: until <= now, retryInMs: Math.max(0, until - now) };
  });
}

export const anyModelReady = () => modelStatus().some((m) => m.ready);

function cool(model, ms) {
  cooldowns.set(model, Date.now() + ms);
}

const sleep = (ms) => new Promise((r) => setTimeout(r, ms));

/* ---------------- rate guard (protects the free tier) ---------------- */

const guard = {
  genStamps: [],
  embedStamps: [],
  async waitGen(rpm = 14) {
    for (;;) {
      const recent = this.genStamps.filter((t) => Date.now() - t < 60_000);
      if (recent.length < rpm) break;
      await sleep(60_000 - (Date.now() - recent[0]) + 50);
      this.genStamps = this.genStamps.filter((t) => Date.now() - t < 60_000);
    }
    this.genStamps.push(Date.now());
    this.genStamps = this.genStamps.filter((t) => Date.now() - t < 60_000);
  },
  async waitEmbed(count = 1, rpm = 100) {
    for (;;) {
      const recent = this.embedStamps.filter((t) => Date.now() - t < 60_000);
      if (recent.length + count <= rpm) break;
      await sleep(60_000 - (Date.now() - recent[0]) + 50);
      this.embedStamps = this.embedStamps.filter((t) => Date.now() - t < 60_000);
    }
    this.embedStamps.push(Date.now());
  },
};

/* ---------------- request body ---------------- */

function body({ prompt, system, temperature = 0.3, maxTokens = 1024, json = false, thinking = 0 }) {
  const b = {
    contents: [{ role: "user", parts: [{ text: prompt }] }],
    generationConfig: {
      temperature,
      maxOutputTokens: maxTokens,
      ...(json ? { responseMimeType: "application/json" } : {}),
      // Thinking tokens count against maxOutputTokens; keep them off for judge/rerank latency.
      thinkingConfig: { thinkingBudget: thinking },
    },
  };
  if (system) b.systemInstruction = { parts: [{ text: system }] };
  return b;
}

/* ---------------- single-model request ---------------- */

async function postModel(model, suffix, payload, { retries = 2 } = {}) {
  let lastErr;

  if (noThinking.has(model) && payload?.generationConfig?.thinkingConfig) {
    delete payload.generationConfig.thinkingConfig;
  }

  for (let attempt = 0; attempt <= retries; attempt++) {
    let res;
    try {
      res = await fetch(`${BASE}/models/${model}${suffix}`, {
        method: "POST",
        headers: { "Content-Type": "application/json", "x-goog-api-key": KEY },
        body: JSON.stringify(payload),
      });
    } catch (netErr) {
      lastErr = new Error(`network: ${netErr?.message || netErr}`);
      if (attempt === retries) break;
      await sleep(700 * 2 ** attempt);
      continue;
    }

    if (res.ok) return res;
    const text = await res.text();

    // Bad key — trying another model cannot help.
    if (res.status === 400 && /API key not valid|API_KEY_INVALID/i.test(text)) {
      throw new FatalError("GEMINI_API_KEY is invalid");
    }

    // This model does not accept thinkingConfig: drop it and retry the same model.
    if (res.status === 400 && payload?.generationConfig?.thinkingConfig) {
      noThinking.add(model);
      delete payload.generationConfig.thinkingConfig;
      console.warn(`[gemini] ${model} rejects thinkingConfig — retrying without it`);
      lastErr = new Error(`${model}: thinkingConfig rejected`);
      continue;
    }
    if (res.status === 403 && /PERMISSION_DENIED|not enabled/i.test(text)) {
      throw new FatalError(`Gemini access denied: ${text.slice(0, 120)}`);
    }

    // Retired or unavailable model for this key → move on immediately.
    if (res.status === 404 || /is not found|is not supported|not available/i.test(text)) {
      throw new ModelUnavailableError(`${model}: not available for this key`);
    }

    // Quota. A daily cap is terminal for this model today; a per-minute cap is
    // worth one short retry, then we move on rather than stalling the user.
    if (res.status === 429) {
      if (/per day|daily limit/i.test(text)) {
        throw new QuotaError(`${model}: daily quota exhausted`);
      }
      lastErr = new QuotaError(`${model}: rate limited`);
      if (attempt === retries) break;
      // Google tells us how long to wait — respect it (capped so a request never hangs).
      const told = /"retryDelay":\s*"(\d+(?:\.\d+)?)s"/.exec(text);
      const waitMs = told ? Math.min(Number(told[1]) * 1000, 20_000) : 1500 * 2 ** attempt;
      await sleep(waitMs + Math.random() * 400);
      continue;
    }

    if (res.status >= 500) {
      lastErr = new Error(`${model}: HTTP ${res.status}`);
      if (attempt === retries) break;
      await sleep(900 * 2 ** attempt + Math.random() * 250);
      continue;
    }

    throw new Error(`${model}: HTTP ${res.status} — ${text.slice(0, 200)}`);
  }

  throw lastErr || new Error(`${model}: request failed`);
}

/** Run `fn(model)` against the first healthy model, cooling down the ones that fail. */
async function withModel(fn) {
  if (!KEY) throw new FatalError("GEMINI_API_KEY is not set");
  if (!EMBED_MODEL) throw new FatalError("GEMINI_EMBED_MODEL is not set");
  const tried = [];

  for (const model of chain()) {
    const until = cooldowns.get(model) || 0;
    if (until > Date.now()) {
      tried.push(`${model} (cooling ${Math.ceil((until - Date.now()) / 1000)}s)`);
      continue;
    }
    try {
      const out = await fn(model);
      lastModel = model;
      cooldowns.delete(model);
      return { out, model };
    } catch (err) {
      if (err instanceof FatalError) throw err;
      if (err instanceof ModelUnavailableError) cool(model, 24 * 3600_000);
      else if (err instanceof QuotaError) cool(model, COOL_MS);
      else cool(model, 60_000);
      tried.push(`${model} → ${String(err?.message || err).slice(0, 80)}`);
    }
  }

  const err = new Error(`NO_MODEL: ${tried.join(" | ") || "no models configured"}`);
  err.code = "NO_MODEL";
  throw err;
}

/* ---------------- generate ---------------- */

export async function generate(prompt, opts = {}) {
  await guard.waitGen();
  const { out } = await withModel(async (model) => {
    const res = await postModel(model, ":generateContent", body({ prompt, ...opts }));
    const data = await res.json();
    return (data?.candidates?.[0]?.content?.parts || []).map((p) => p.text || "").join("").trim();
  });
  return out;
}

export async function generateJSON(prompt, opts = {}) {
  const raw = await generate(prompt, { maxTokens: 2048, ...opts, json: true, temperature: 0.0 });
  try {
    return JSON.parse(raw);
  } catch {
    const m = raw.match(/\{[\s\S]*\}/);
    if (m) {
      try { return JSON.parse(m[0]); } catch { /* noop */ }
    }
    return null;
  }
}

/** Async generator of text deltas (SSE from Gemini). */
export async function* generateStream(prompt, opts = {}) {
  await guard.waitGen();

  // Failover happens before the first token: if a model is dead we never open
  // the stream, so the caller can still fall back cleanly.
  const { out: res, model } = await withModel((m) =>
    postModel(m, ":streamGenerateContent?alt=sse", body({ prompt, ...opts }))
  );

  const reader = res.body.getReader();
  const decoder = new TextDecoder();
  let buffer = "";

  while (true) {
    const { value, done } = await reader.read();
    if (done) break;
    buffer += decoder.decode(value, { stream: true });
    const lines = buffer.split("\n");
    buffer = lines.pop() || "";
    for (const line of lines) {
      if (!line.startsWith("data:")) continue;
      const payload = line.slice(5).trim();
      if (!payload || payload === "[DONE]") continue;
      try {
        const json = JSON.parse(payload);
        const parts = json?.candidates?.[0]?.content?.parts || [];
        for (const p of parts) if (p.text) yield p.text;
      } catch {
        /* partial frame, ignore */
      }
    }
  }

  lastModel = model;
}

/* ---------------- embeddings ---------------- */

/** Embeddings are cached on disk so a re-ingest only pays for new text. */
const CACHE_FILE = new URL("../data/embed-cache.json", import.meta.url);
let embedCache = null;
let cacheDirty = false;

function loadCache() {
  if (embedCache) return embedCache;
  try {
    embedCache = JSON.parse(readFileSync(CACHE_FILE, "utf8"));
  } catch {
    embedCache = {};
  }
  return embedCache;
}

function saveCache() {
  if (!cacheDirty) return;
  try {
    writeFileSync(CACHE_FILE, JSON.stringify(embedCache));
    cacheDirty = false;
  } catch (err) {
    console.warn("[gemini] could not write embedding cache:", err?.message);
  }
}

const cacheKey = (text, taskType) =>
  createHash("sha1").update(taskType).update("\u0000").update(String(text).slice(0, 8000)).digest("hex");

export async function embed(texts, taskType = "RETRIEVAL_DOCUMENT") {
  if (!KEY) throw new FatalError("GEMINI_API_KEY is not set");
  const store = loadCache();
  const keys = texts.map((t) => cacheKey(t, taskType));
  const out = new Array(texts.length);
  const missing = [];

  keys.forEach((key, i) => {
    if (Array.isArray(store[key])) out[i] = store[key];
    else missing.push(i);
  });
  if (!missing.length) return out;

  const BATCH = 50; // gemini-embedding-001 accepts up to 100 inputs per request
  for (let start = 0; start < missing.length; start += BATCH) {
    const indices = missing.slice(start, start + BATCH);
    await guard.waitEmbed(1);
    // Embeddings always come from EMBED_MODEL — a flash generation model does not
    // expose embedContent, so the generation failover chain must not be used here.
    const res = await postModel(
      EMBED_MODEL,
      ":batchEmbedContents",
      {
        requests: indices.map((i) => ({
          model: `models/${EMBED_MODEL}`,
          content: { parts: [{ text: String(texts[i]).slice(0, 8000) }] },
          taskType,
          outputDimensionality: EMBED_DIM,
        })),
      },
      { retries: 5 }
    );
    const data = await res.json();
    const vectors = data?.embeddings || [];
    if (vectors.length !== indices.length) {
      throw new Error(`embedding count mismatch (${vectors.length}/${indices.length})`);
    }
    vectors.forEach((entry, j) => {
      const clean = entry.values.map((v) => Math.round(v * 1e6) / 1e6);
      out[indices[j]] = clean;
      store[keys[indices[j]]] = clean;
    });
    cacheDirty = true;
    saveCache();
    await sleep(2500); // stay under the free-tier burst limit
  }

  return out;
}
