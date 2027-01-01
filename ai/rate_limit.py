"""Sliding-window rate limiter stored in Valkey (shared by all workers)."""
from __future__ import annotations

import asyncio
import time
import uuid

from redis_client import get_redis, key as rkey

_SLOT_LUA = """
local key = KEYS[1]
local now = tonumber(ARGV[1])
local window = tonumber(ARGV[2])
local limit = tonumber(ARGV[3])
local member = ARGV[4]
redis.call('ZREMRANGEBYSCORE', key, '-inf', now - window)
local count = redis.call('ZCARD', key)
if count >= limit then
  local oldest = redis.call('ZRANGE', key, 0, 0, 'WITHSCORES')
  if oldest[2] then
    local wait = window - (now - tonumber(oldest[2]))
    if wait > 0 then
      return math.ceil(wait * 1000)
    end
  end
  return 1000
end
redis.call('ZADD', key, now, member)
redis.call('EXPIRE', key, math.ceil(window) + 5)
return 0
"""


async def acquire_slot(name: str, limit: int, window: float = 60.0) -> int:
    """Try to take one slot. Returns 0 on success, or milliseconds to wait."""
    if limit <= 0:
        return 0
    redis = await get_redis()
    member = f"{time.time_ns()}-{uuid.uuid4().hex}"
    wait_ms = await redis.eval(_SLOT_LUA, 1, rkey("ratelimit", name), time.time(), window, limit, member)
    return int(wait_ms or 0)


async def wait_slot(name: str, limit: int, window: float = 60.0) -> None:
    """Wait until a slot is free, then take it (used for Gemini RPM limits)."""
    while True:
        wait_ms = await acquire_slot(name, limit, window)
        if wait_ms <= 0:
            return
        await asyncio.sleep(min(wait_ms / 1000 + 0.05, 10.0))


class SlidingWindowLimiter:
    async def hit(self, name: str, limit: int, window: float) -> bool:
        return await acquire_slot(name, limit, window) == 0


limiter = SlidingWindowLimiter()
