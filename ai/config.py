"""Central configuration for the Fatima Care AI service.

Every environment variable is read here once, so services do not scatter
os.environ lookups across the codebase.
"""
from __future__ import annotations

import os
from pathlib import Path


def _bool(name: str, default: bool) -> bool:
    return os.environ.get(name, str(default)).strip().lower() in ("1", "true", "yes", "on")


def _int(name: str, default: int) -> int:
    try:
        return int(os.environ.get(name, str(default)))
    except ValueError:
        return default


def _clamp(value: int, low: int, high: int) -> int:
    return max(low, min(high, value))


def _list(name: str, default: str) -> list[str]:
    return [m.strip() for m in os.environ.get(name, default).split(",") if m.strip()]


class Settings:
    # --- service ---
    INTERNAL_TOKEN = os.environ.get("AFH_INTERNAL_TOKEN", "")
    HOST = os.environ.get("AFH_HOST", "0.0.0.0")
    PORT = _int("AFH_PORT", 8001)
    # Up to 5 FastAPI (uvicorn) worker processes. Shared state lives in Valkey.
    API_WORKERS = _clamp(_int("AFH_API_WORKERS", 2), 1, 5)

    # --- files (uploads and corpus still live on the shared /data volume) ---
    DATA_DIR = Path(os.environ.get("AFH_DATA", "/data")).resolve()
    CORPUS_DIR = Path(os.environ.get("AFH_CORPUS", "/app/corpus")).resolve()

    # --- PostgreSQL (one database shared with Laravel) ---
    DATABASE_URL = os.environ.get("DATABASE_URL", "")
    DB_HOST = os.environ.get("DB_HOST", "db")
    DB_PORT = _int("DB_PORT", 5432)
    DB_DATABASE = os.environ.get("DB_DATABASE", "afh")
    DB_USERNAME = os.environ.get("DB_USERNAME") or os.environ.get("DB_USER") or "afh"
    DB_PASSWORD = os.environ.get("DB_PASSWORD", "")
    DB_POOL_MIN = _int("DB_POOL_MIN", 1)
    DB_POOL_MAX = _int("DB_POOL_MAX", 10)

    # --- Valkey / Redis (queue, rate limits, cooldowns, embedding cache) ---
    REDIS_URL = os.environ.get("REDIS_URL", "")
    REDIS_HOST = os.environ.get("REDIS_HOST", "valkey")
    REDIS_PORT = _int("REDIS_PORT", 6379)
    REDIS_DB = _int("REDIS_DB", 0)
    REDIS_PASSWORD = os.environ.get("REDIS_PASSWORD", "")
    REDIS_PREFIX = os.environ.get("AFH_REDIS_PREFIX", "afh")

    # --- background workers ---
    # Up to 5 concurrent job workers in the ai-worker service.
    JOB_WORKERS = _clamp(_int("AFH_JOB_WORKERS", 5), 1, 5)
    WORKER_MEMORY_MB = _int("WORKER_MEMORY_MB", 512)
    JOB_MAX_RETRIES = _int("JOB_MAX_RETRIES", 3)
    JOB_RETRY_BASE_SECONDS = _int("JOB_RETRY_BASE_SECONDS", 15)
    JOB_TIMEOUT_SECONDS = _int("JOB_TIMEOUT_SECONDS", 900)
    JOB_POLL_TIMEOUT = _int("JOB_POLL_TIMEOUT", 5)

    # --- Gemini ---
    GEMINI_API_KEY = os.environ.get("GEMINI_API_KEY", "")
    GEMINI_MODEL = os.environ.get("GEMINI_MODEL", "gemini-3.5-flash")
    GEMINI_FALLBACK_MODELS = _list(
        "GEMINI_FALLBACK_MODELS",
        "gemini-2.5-flash,gemini-2.0-flash,gemini-1.5-flash,gemini-flash-latest",
    )
    GEMINI_EMBED_MODEL = os.environ.get("GEMINI_EMBED_MODEL", "gemini-embedding-001")
    EMBED_DIM = _int("EMBED_DIM", 768)
    GEN_RPM = _int("GEMINI_GEN_RPM", 14)
    EMBED_RPM = _int("GEMINI_EMBED_RPM", 100)
    MODEL_COOLDOWN_MS = _int("MODEL_COOLDOWN_MS", 10 * 60_000)
    EMBED_CACHE_TTL = _int("EMBED_CACHE_TTL", 30 * 24 * 3600)

    # --- RAG ---
    TOP_K_RETRIEVE = _int("TOP_K_RETRIEVE", 20)
    TOP_K_FINAL = _int("TOP_K_FINAL", 5)
    HISTORY_TURNS = _int("HISTORY_TURNS", 6)
    JUDGE_ENABLED = _bool("JUDGE_ENABLED", True)

    # --- chunking ---
    MAX_CHUNK_CHARS = _int("MAX_CHUNK_CHARS", 1500)
    MIN_CHUNK_CHARS = _int("MIN_CHUNK_CHARS", 350)
    CHUNK_OVERLAP = _int("CHUNK_OVERLAP", 250)

    # --- limits ---
    CHAT_LIMIT_PER_MINUTE = _int("CHAT_LIMIT_PER_MINUTE", 10)
    MAX_QUERY_CHARS = _int("MAX_QUERY_CHARS", 1200)
    STALE_JOB_MINUTES = _int("STALE_JOB_MINUTES", 30)

    # --- evaluation (LangSmith) ---
    LANGSMITH_API_KEY = os.environ.get("LANGSMITH_API_KEY") or os.environ.get("LANGCHAIN_API_KEY") or ""
    LANGSMITH_DATASET = os.environ.get("LANGSMITH_DATASET", "afh-chatbot-eval")


settings = Settings()
