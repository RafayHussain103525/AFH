"""Shared PostgreSQL store for Laravel and the RAG service.

One database (with pgvector for embeddings) is used by both apps: Laravel owns
media, content, news, users and dashboard reads; this service owns documents,
chunks, chat log, leads, evaluation runs and worker job records.

A connection pool is created once per process. `connection()` is an async
context manager that borrows a connection from the pool and returns it.
"""
from __future__ import annotations

import asyncio
from contextlib import asynccontextmanager
from urllib.parse import quote_plus

import asyncpg

from config import settings

_EMBED_DIM = max(1, settings.EMBED_DIM)

SCHEMA = f"""
CREATE TABLE IF NOT EXISTS documents (
  id TEXT PRIMARY KEY,
  filename TEXT NOT NULL,
  stored_path TEXT,
  status TEXT NOT NULL DEFAULT 'queued',
  error TEXT,
  page_count INTEGER,
  chunk_count INTEGER,
  uploaded_by TEXT,
  created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE IF NOT EXISTS chunks (
  id BIGSERIAL PRIMARY KEY,
  document_id TEXT NOT NULL REFERENCES documents(id) ON DELETE CASCADE,
  chunk_index INTEGER NOT NULL,
  content TEXT NOT NULL,
  embedding vector({_EMBED_DIM}),
  meta JSONB,
  UNIQUE (document_id, chunk_index)
);
CREATE INDEX IF NOT EXISTS idx_chunks_doc ON chunks (document_id);
CREATE INDEX IF NOT EXISTS idx_chunks_embedding ON chunks USING hnsw (embedding vector_cosine_ops);
CREATE INDEX IF NOT EXISTS idx_chunks_content_fts ON chunks USING gin (to_tsvector('english', content));
CREATE TABLE IF NOT EXISTS leads (
  id TEXT PRIMARY KEY,
  name TEXT,
  email TEXT,
  phone TEXT,
  company TEXT,
  message TEXT,
  source TEXT NOT NULL DEFAULT 'form',
  session_id TEXT,
  status TEXT NOT NULL DEFAULT 'new',
  created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE IF NOT EXISTS chat_messages (
  id BIGSERIAL PRIMARY KEY,
  session_id TEXT NOT NULL,
  role TEXT NOT NULL,
  content TEXT NOT NULL,
  judge_score DOUBLE PRECISION,
  judge_feedback TEXT,
  latency_ms INTEGER,
  created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX IF NOT EXISTS idx_chat_session ON chat_messages (session_id);
CREATE TABLE IF NOT EXISTS eval_runs (
  id TEXT PRIMARY KEY,
  status TEXT NOT NULL DEFAULT 'running',
  backend TEXT,
  dataset TEXT,
  total INTEGER DEFAULT 0,
  passed INTEGER DEFAULT 0,
  accuracy DOUBLE PRECISION,
  fact_accuracy DOUBLE PRECISION,
  judge_accuracy DOUBLE PRECISION,
  groundedness DOUBLE PRECISION,
  relevance DOUBLE PRECISION,
  clarity DOUBLE PRECISION,
  overall DOUBLE PRECISION,
  langsmith_url TEXT,
  experiment_name TEXT,
  error TEXT,
  started_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
  finished_at TIMESTAMPTZ
);
CREATE TABLE IF NOT EXISTS eval_results (
  id BIGSERIAL PRIMARY KEY,
  run_id TEXT NOT NULL REFERENCES eval_runs(id) ON DELETE CASCADE,
  idx INTEGER,
  question TEXT,
  expected TEXT,
  answer TEXT,
  passed INTEGER DEFAULT 0,
  fact_match INTEGER DEFAULT 0,
  fact_score DOUBLE PRECISION,
  correct INTEGER,
  correctness_reason TEXT,
  groundedness DOUBLE PRECISION,
  relevance DOUBLE PRECISION,
  clarity DOUBLE PRECISION,
  overall DOUBLE PRECISION,
  latency_ms INTEGER,
  degraded INTEGER DEFAULT 0
);
CREATE INDEX IF NOT EXISTS idx_eval_results_run ON eval_results (run_id);
CREATE TABLE IF NOT EXISTS worker_jobs (
  id TEXT PRIMARY KEY,
  type TEXT NOT NULL,
  status TEXT NOT NULL DEFAULT 'queued',
  attempts INTEGER NOT NULL DEFAULT 0,
  max_retries INTEGER NOT NULL DEFAULT 3,
  payload JSONB,
  error TEXT,
  memory_mb DOUBLE PRECISION,
  created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
  started_at TIMESTAMPTZ,
  finished_at TIMESTAMPTZ
);
CREATE INDEX IF NOT EXISTS idx_worker_jobs_status ON worker_jobs (status, type);
CREATE TABLE IF NOT EXISTS job_errors (
  id BIGSERIAL PRIMARY KEY,
  job_id TEXT NOT NULL REFERENCES worker_jobs(id) ON DELETE CASCADE,
  attempt INTEGER,
  error TEXT,
  memory_mb DOUBLE PRECISION,
  created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX IF NOT EXISTS idx_job_errors_job ON job_errors (job_id);
"""

_pool: asyncpg.Pool | None = None
_lock = asyncio.Lock()
_initialized = False


def dsn() -> str:
    if settings.DATABASE_URL:
        return settings.DATABASE_URL
    user = quote_plus(settings.DB_USERNAME)
    auth = f"{user}:{quote_plus(settings.DB_PASSWORD)}" if settings.DB_PASSWORD else user
    return f"postgresql://{auth}@{settings.DB_HOST}:{settings.DB_PORT}/{settings.DB_DATABASE}"


def vector_literal(values: list[float]) -> str:
    """pgvector text input, e.g. [0.12,0.34,...]."""
    return "[" + ",".join(f"{float(v):.6f}" for v in values) + "]"


async def _init_connection(conn: asyncpg.Connection) -> None:
    """Let asyncpg pass pgvector literals as text without a codec package."""
    try:
        await conn.set_type_codec(
            "vector", schema="public", encoder=str, decoder=str, format="text"
        )
    except Exception:
        pass


async def init_db() -> None:
    """Create/verify tables once per process and prepare the pool."""
    global _pool, _initialized
    if _initialized and _pool is not None:
        return
    async with _lock:
        if not _initialized:
            conn = await asyncpg.connect(dsn(), command_timeout=60)
            try:
                async with conn.transaction():
                    # Serialise schema creation across uvicorn workers and the worker service.
                    await conn.execute("SELECT pg_advisory_xact_lock(918273645)")
                    await conn.execute("CREATE EXTENSION IF NOT EXISTS vector")
                    await conn.execute(SCHEMA)
            finally:
                await conn.close()
            _initialized = True
        if _pool is None:
            _pool = await asyncpg.create_pool(
                dsn(),
                min_size=max(1, settings.DB_POOL_MIN),
                max_size=max(settings.DB_POOL_MIN, settings.DB_POOL_MAX),
                command_timeout=60,
                init=_init_connection,
            )


@asynccontextmanager
async def connection():
    """Borrow one pooled connection. Do not call this before init_db()."""
    if _pool is None:
        await init_db()
    assert _pool is not None
    async with _pool.acquire() as conn:
        yield conn


async def close_db() -> None:
    global _pool, _initialized
    if _pool is not None:
        await _pool.close()
    _pool = None
    _initialized = False
