"""Valkey-backed job queue shared by the API and the ai-worker service.

Each job has a row in `worker_jobs` (status, attempts, error, memory) and a
JSON message in the Valkey list. Failed jobs go to a Valkey sorted set with a
retry time; a promoter task moves due jobs back to the queue.
"""
from __future__ import annotations

import json
import uuid

import database as dbm
from config import settings
from redis_client import get_redis, key

QUEUE_KEY = key("jobs", "queue")
RETRY_KEY = key("jobs", "retry")


async def enqueue(job_type: str, payload: dict, max_retries: int | None = None) -> str:
    job_id = uuid.uuid4().hex
    retries = settings.JOB_MAX_RETRIES if max_retries is None else max(0, int(max_retries))
    message = {"id": job_id, "type": job_type, "payload": payload}
    async with dbm.connection() as conn:
        await conn.execute(
            "INSERT INTO worker_jobs (id, type, status, attempts, max_retries, payload) "
            "VALUES ($1, $2, 'queued', 0, $3, $4::jsonb)",
            job_id, job_type, retries, json.dumps(payload),
        )
    redis = await get_redis()
    await redis.lpush(QUEUE_KEY, json.dumps(message))
    return job_id


async def has_active(job_type: str) -> bool:
    """True when a job of this type is queued, running or waiting for retry."""
    async with dbm.connection() as conn:
        return bool(await conn.fetchval(
            "SELECT EXISTS(SELECT 1 FROM worker_jobs "
            "WHERE type = $1 AND status IN ('queued', 'running', 'retry'))",
            job_type,
        ))
