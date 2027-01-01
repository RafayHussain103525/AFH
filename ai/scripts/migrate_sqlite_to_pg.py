#!/usr/bin/env python3
"""One-time data copy: old SQLite file (/data/afh.db) -> PostgreSQL.

Run inside the ai container after Laravel migrations have created the tables:

    docker exec afh-ai python scripts/migrate_sqlite_to_pg.py --replace

--replace empties the copied tables first, then copies every row (including
embeddings into pgvector, JSON columns, timestamps and IDs) and resets the
PostgreSQL sequences. Without --replace rows are inserted with ON CONFLICT DO
NOTHING.
"""
from __future__ import annotations

import argparse
import asyncio
import json
import sqlite3
import struct
import sys
from datetime import datetime, timezone
from pathlib import Path

sys.path.insert(0, str(Path(__file__).resolve().parent.parent))

import asyncpg  # noqa: E402

from config import settings  # noqa: E402
from database import dsn  # noqa: E402

# table -> {column: conversion}
SPECS: dict[str, dict[str, str]] = {
    # Laravel's timestamps() columns are timestamp without time zone → ts_naive
    "users": {"email_verified_at": "ts_naive", "created_at": "ts_naive", "updated_at": "ts_naive"},
    "media": {"variants": "json", "created_at": "ts_naive", "updated_at": "ts_naive"},
    "contents": {"created_at": "ts_naive", "updated_at": "ts_naive"},
    "news_items": {"published": "bool", "published_on": "date", "created_at": "ts_naive", "updated_at": "ts_naive"},
    "documents": {"created_at": "ts"},
    "chunks": {"embedding": "vector", "meta": "jsonb"},
    "leads": {"created_at": "ts"},
    "chat_messages": {"created_at": "ts"},
    "eval_runs": {"started_at": "ts", "finished_at": "ts"},
    "eval_results": {},
}

SERIAL_TABLES = ["users", "media", "contents", "news_items", "chunks", "chat_messages", "eval_results"]


def _ts(value):
    if value is None or value == "":
        return None
    if isinstance(value, datetime):
        dt = value
    else:
        dt = datetime.fromisoformat(str(value).replace("Z", "+00:00"))
    if dt.tzinfo is None:
        dt = dt.replace(tzinfo=timezone.utc)
    return dt


def _ts_naive(value):
    dt = _ts(value)
    return dt.replace(tzinfo=None) if dt else None


def _date(value):
    dt = _ts(value)
    return dt.date() if dt else None


def _bool(value):
    if isinstance(value, (int, float)):
        return bool(value)
    return str(value).strip().lower() in ("1", "true", "t", "yes")


def _json(value):
    if value is None:
        return None
    return value if isinstance(value, str) else json.dumps(value)


def _vector(value):
    if value is None:
        return None
    if isinstance(value, (bytes, bytearray, memoryview)):
        raw = bytes(value)
        n = len(raw) // 4
        if n == 0:
            return None
        values = struct.unpack(f"<{n}f", raw[: n * 4])
        return "[" + ",".join(f"{v:.6f}" for v in values) + "]"
    if isinstance(value, str) and value.strip().startswith("["):
        return value
    return None


CONVERTERS = {"ts": _ts, "ts_naive": _ts_naive, "date": _date, "bool": _bool, "json": _json,
              "jsonb": _json, "vector": _vector}
CASTS = {"json": "json", "jsonb": "jsonb", "vector": "vector"}


async def copy_table(src: sqlite3.Connection, pg: asyncpg.Connection, table: str, replace: bool) -> int:
    exists = src.execute(
        "SELECT 1 FROM sqlite_master WHERE type='table' AND name=?", (table,)
    ).fetchone()
    if not exists:
        return 0
    src.row_factory = sqlite3.Row
    sqlite_cols = [r["name"] for r in src.execute(f"PRAGMA table_info({table})")]
    types = SPECS.get(table, {})
    cols = [c for c in sqlite_cols if c in types or c in {
        "id", "name", "email", "email_verified_at", "password", "remember_token", "created_at", "updated_at",
        "username", "slug", "title", "alt", "caption", "slot", "width", "height", "lqip", "variants", "source",
        "bytes", "key", "label", "value", "tag", "body", "media_id", "published", "published_on", "filename",
        "stored_path", "status", "error", "page_count", "chunk_count", "uploaded_by", "document_id", "chunk_index",
        "content", "embedding", "meta", "phone", "company", "message", "session_id", "role", "judge_score",
        "judge_feedback", "latency_ms", "backend", "dataset", "total", "passed", "accuracy", "fact_accuracy",
        "judge_accuracy", "groundedness", "relevance", "clarity", "overall", "langsmith_url", "experiment_name",
        "started_at", "finished_at", "run_id", "idx", "question", "expected", "answer", "fact_match", "fact_score",
        "correct", "correctness_reason", "degraded",
    }]
    cols_q = ", ".join(f'"{c}"' for c in cols)
    rows_in = src.execute(f"SELECT {', '.join(cols)} FROM {table}").fetchall()
    if not rows_in:
        return 0

    placeholders = []
    for i, col in enumerate(cols):
        cast = CASTS.get(types.get(col, ""), "")
        placeholders.append(f"${i + 1}{('::' + cast) if cast else ''}")
    sql = f'INSERT INTO "{table}" ({cols_q}) VALUES ({", ".join(placeholders)})'
    if not replace:
        sql += " ON CONFLICT DO NOTHING"

    payload = []
    for row in rows_in:
        values = []
        for col in cols:
            val = row[col]
            conv = types.get(col)
            values.append(CONVERTERS[conv](val) if conv else val)
        payload.append(tuple(values))

    await pg.executemany(sql, payload)
    return len(payload)


async def run(sqlite_path: str, replace: bool) -> None:
    if not Path(sqlite_path).is_file():
        print(f"SQLite file not found: {sqlite_path}")
        return
    src = sqlite3.connect(sqlite_path)
    src.row_factory = sqlite3.Row
    pg = await asyncpg.connect(dsn())
    try:
        async with pg.transaction():
            if replace:
                tables = ", ".join(f'"{t}"' for t in SPECS)
                await pg.execute(f"TRUNCATE TABLE {tables} RESTART IDENTITY CASCADE")
            for table in SPECS:
                try:
                    n = await copy_table(src, pg, table, replace)
                    print(f"copied {table}: {n} row(s)")
                except Exception as exc:
                    print(f"FAILED {table}: {type(exc).__name__}: {exc}")
                    raise
            for table in SERIAL_TABLES:
                await pg.execute(
                    f"SELECT setval(pg_get_serial_sequence('{table}', 'id'), "
                    f"COALESCE((SELECT MAX(id) FROM \"{table}\"), 0) + 1, false)"
                )
        print("migration complete")
    finally:
        await pg.close()
        src.close()


def main() -> None:
    parser = argparse.ArgumentParser(description="Copy SQLite data into PostgreSQL")
    parser.add_argument("--sqlite", default="/data/afh.db", help="path to the old SQLite file")
    parser.add_argument("--replace", action="store_true", help="empty target tables before copying")
    args = parser.parse_args()
    asyncio.run(run(args.sqlite, args.replace))


if __name__ == "__main__":
    main()
