"""Shared Valkey (Redis-compatible) client.

Valkey holds state that must be the same in every FastAPI worker and the job
worker pool: rate-limit buckets, Gemini model cooldowns/RPM counters, the
embedding cache, and the job queue/retry set.
"""
from __future__ import annotations

from urllib.parse import quote

import redis.asyncio as aioredis

from config import settings

_client: aioredis.Redis | None = None


def redis_url() -> str:
    if settings.REDIS_URL:
        return settings.REDIS_URL
    auth = f":{quote(settings.REDIS_PASSWORD, safe='')}@" if settings.REDIS_PASSWORD else ""
    return f"redis://{auth}{settings.REDIS_HOST}:{settings.REDIS_PORT}/{settings.REDIS_DB}"


def key(*parts) -> str:
    return settings.REDIS_PREFIX + ":" + ":".join(str(p) for p in parts)


async def get_redis() -> aioredis.Redis:
    global _client
    if _client is None:
        _client = aioredis.from_url(
            redis_url(),
            decode_responses=True,
            socket_timeout=10,
            socket_connect_timeout=10,
            health_check_interval=30,
        )
    return _client


async def close_redis() -> None:
    global _client
    if _client is not None:
        await _client.aclose()
    _client = None
