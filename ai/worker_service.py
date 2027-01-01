"""Valkey job worker pool for Fatima Care AI.

Runs up to 5 concurrent async workers (AFH_JOB_WORKERS, clamped to 1..5).
Features:
- jobs are popped from a Valkey list; failed jobs are retried with exponential
  backoff through a Valkey sorted set (JOB_MAX_RETRIES, JOB_RETRY_BASE_SECONDS)
- every failure is written to the `job_errors` table with traceback and also
  logged to stderr
- memory (RSS) is measured after each job, saved on the `worker_jobs` row, and
  the process recycles itself when RSS exceeds WORKER_MEMORY_MB
- jobs interrupted by a worker restart are re-queued on startup
- each job has a timeout (JOB_TIMEOUT_SECONDS)
"""
from __future__ import annotations

import asyncio
import json
import logging
import os
import signal
import sys
import time
import traceback

import database as dbm
import worker
from config import settings
from jobs import QUEUE_KEY, RETRY_KEY
from redis_client import close_redis, get_redis

log = logging.getLogger("afh.worker")
STOP = asyncio.Event()
RECYCLE_REQUESTED = False


def rss_mb() -> float:
    try:
        with open("/proc/self/status", "r", encoding="utf-8") as fh:
            for line in fh:
                if line.startswith("VmRSS:"):
                    return round(int(line.split()[1]) / 1024.0, 1)
    except Exception:
        pass
    return 0.0


async def _requeue(job: dict) -> None:
    redis = await get_redis()
    await redis.lpush(QUEUE_KEY, json.dumps(job))


async def recover_orphaned_jobs() -> None:
    """Jobs left in 'running' by a crash/restart are re-queued or failed."""
    async with dbm.connection() as conn:
        rows = await conn.fetch(
            "SELECT id, type, payload, attempts, max_retries FROM worker_jobs WHERE status='running'"
        )
        for row in rows:
            payload = row["payload"]
            if isinstance(payload, str):
                try:
                    payload = json.loads(payload)
                except Exception:
                    payload = {}
            job = {"id": row["id"], "type": row["type"], "payload": payload or {}}
            if row["attempts"] <= row["max_retries"]:
                await conn.execute(
                    "UPDATE worker_jobs SET status='queued', error='Worker restarted before job finished' WHERE id=$1",
                    row["id"],
                )
                await _requeue(job)
                log.warning("requeued interrupted job %s (%s)", row["id"], row["type"])
            else:
                await conn.execute(
                    "UPDATE worker_jobs SET status='failed', error='Worker restarted before job finished', "
                    "finished_at=now() WHERE id=$1",
                    row["id"],
                )


async def process_job(job: dict) -> None:
    global RECYCLE_REQUESTED
    job_id = str(job.get("id") or "")
    job_type = str(job.get("type") or "")
    payload = job.get("payload") or {}
    if not job_id:
        log.error("dropping job without id: %s", str(job)[:200])
        return

    async with dbm.connection() as conn:
        row = await conn.fetchrow("SELECT attempts, max_retries FROM worker_jobs WHERE id=$1", job_id)
        if row is None:
            await conn.execute(
                "INSERT INTO worker_jobs (id, type, status, attempts, max_retries, payload) "
                "VALUES ($1, $2, 'queued', 0, $3, $4::jsonb) ON CONFLICT (id) DO NOTHING",
                job_id, job_type, settings.JOB_MAX_RETRIES, json.dumps(payload),
            )
            attempts, max_retries = 0, settings.JOB_MAX_RETRIES
        else:
            attempts, max_retries = int(row["attempts"]), int(row["max_retries"])
        attempts += 1
        await conn.execute(
            "UPDATE worker_jobs SET status='running', attempts=$1, started_at=now(), error=NULL WHERE id=$2",
            attempts, job_id,
        )

    started = time.time()
    try:
        result = await asyncio.wait_for(
            worker.execute_job(job_type, payload),
            timeout=max(1, settings.JOB_TIMEOUT_SECONDS),
        )
        mem = rss_mb()
        async with dbm.connection() as conn:
            await conn.execute(
                "UPDATE worker_jobs SET status='done', finished_at=now(), memory_mb=$1, error=NULL WHERE id=$2",
                mem, job_id,
            )
        log.info("job %s (%s) done in %.1fs rss=%.1fMB result=%.200s",
                 job_id, job_type, time.time() - started, mem, str(result))
        if settings.WORKER_MEMORY_MB > 0 and mem > settings.WORKER_MEMORY_MB:
            RECYCLE_REQUESTED = True
            log.error("worker RSS %.1f MB is above WORKER_MEMORY_MB=%d — recycling worker process",
                      mem, settings.WORKER_MEMORY_MB)
            STOP.set()
    except Exception as exc:
        tb = traceback.format_exc()
        err = f"{type(exc).__name__}: {exc}"[:1000]
        mem = rss_mb()
        log.error("job %s (%s) attempt %d/%d failed: %s", job_id, job_type, attempts, max_retries + 1, err)
        log.debug("job %s traceback:\n%s", job_id, tb)
        async with dbm.connection() as conn:
            await conn.execute(
                "INSERT INTO job_errors (job_id, attempt, error, memory_mb) VALUES ($1, $2, $3, $4)",
                job_id, attempts, tb[:8000], mem,
            )
            if attempts <= max_retries:
                delay = min(settings.JOB_RETRY_BASE_SECONDS * (2 ** (attempts - 1)), 3600)
                await conn.execute(
                    "UPDATE worker_jobs SET status='retry', error=$1, memory_mb=$2 WHERE id=$3",
                    err, mem, job_id,
                )
                redis = await get_redis()
                await redis.zadd(RETRY_KEY, {json.dumps(job): time.time() + delay})
                log.warning("job %s (%s) scheduled for retry %d/%d in %ss",
                            job_id, job_type, attempts, max_retries, delay)
            else:
                await conn.execute(
                    "UPDATE worker_jobs SET status='failed', error=$1, memory_mb=$2, finished_at=now() WHERE id=$3",
                    err, mem, job_id,
                )
                log.error("job %s (%s) failed permanently after %d attempt(s)", job_id, job_type, attempts)
        if settings.WORKER_MEMORY_MB > 0 and mem > settings.WORKER_MEMORY_MB:
            RECYCLE_REQUESTED = True
            log.error("worker RSS %.1f MB is above WORKER_MEMORY_MB=%d — recycling worker process",
                      mem, settings.WORKER_MEMORY_MB)
            STOP.set()


async def consume(worker_no: int) -> None:
    redis = await get_redis()
    while not STOP.is_set():
        try:
            item = await redis.brpop(QUEUE_KEY, timeout=max(1, settings.JOB_POLL_TIMEOUT))
        except asyncio.CancelledError:
            raise
        except Exception:
            log.exception("worker %d could not read the job queue", worker_no)
            await asyncio.sleep(2)
            continue
        if not item:
            continue
        _queue_name, raw = item
        try:
            job = json.loads(raw)
        except Exception:
            log.error("worker %d dropped an invalid job message: %.200s", worker_no, raw)
            continue
        try:
            await process_job(job)
        except asyncio.CancelledError:
            raise
        except Exception:
            log.exception("worker %d crashed while processing job", worker_no)


async def promote_retries() -> None:
    redis = await get_redis()
    while not STOP.is_set():
        try:
            now = time.time()
            due = await redis.zrangebyscore(RETRY_KEY, "-inf", now, start=0, num=50)
            for raw in due:
                if not await redis.zrem(RETRY_KEY, raw):
                    continue
                try:
                    job = json.loads(raw)
                except Exception:
                    log.error("retry promoter dropped an invalid job message: %.200s", raw)
                    continue
                async with dbm.connection() as conn:
                    await conn.execute(
                        "UPDATE worker_jobs SET status='queued' WHERE id=$1 AND status='retry'", job.get("id")
                    )
                await redis.lpush(QUEUE_KEY, raw)
                log.info("promoted retry job %s to the queue", job.get("id"))
        except asyncio.CancelledError:
            raise
        except Exception:
            log.exception("retry promoter failed")
        await asyncio.sleep(1)


async def main() -> int:
    logging.basicConfig(
        level=os.environ.get("LOG_LEVEL", "INFO").upper(),
        format="%(asctime)s %(levelname)s %(process)d %(name)s: %(message)s",
    )
    log.info("worker pool starting: concurrency=%d memory_limit=%dMB retries=%d queue=%s",
             settings.JOB_WORKERS, settings.WORKER_MEMORY_MB, settings.JOB_MAX_RETRIES, QUEUE_KEY)
    await dbm.init_db()
    await work_cleanup()
    await recover_orphaned_jobs()

    loop = asyncio.get_running_loop()
    for sig in (signal.SIGINT, signal.SIGTERM):
        try:
            loop.add_signal_handler(sig, STOP.set)
        except NotImplementedError:
            pass

    tasks = [asyncio.create_task(promote_retries(), name="retry-promoter")]
    tasks += [asyncio.create_task(consume(i), name=f"job-worker-{i}") for i in range(1, settings.JOB_WORKERS + 1)]
    try:
        await asyncio.gather(*tasks)
    except asyncio.CancelledError:
        pass
    finally:
        STOP.set()
        for task in tasks:
            task.cancel()
        await asyncio.gather(*tasks, return_exceptions=True)
        await close_redis()
        await dbm.close_db()
    log.info("worker pool stopped (recycle=%s)", RECYCLE_REQUESTED)
    return 1 if RECYCLE_REQUESTED else 0


async def work_cleanup() -> None:
    try:
        await worker.cleanup_stale_jobs()
    except Exception:
        log.exception("stale job cleanup failed")


if __name__ == "__main__":
    try:
        code = asyncio.run(main())
    except KeyboardInterrupt:
        code = 0
    sys.exit(code)
