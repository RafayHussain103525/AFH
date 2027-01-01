"""Background job execution (ingestion and evaluation) and stale job cleanup.

Jobs are queued in Valkey by the API and run by `worker_service.py` in the
ai-worker container (up to 5 concurrent workers, retries, memory tracking).
"""
from __future__ import annotations

import logging

import database as dbm
from config import settings
from services.evaluation import run_evaluation
from services.ingestion import ingest

log = logging.getLogger("afh.worker")


async def fail_stale_eval_runs() -> None:
    async with dbm.connection() as conn:
        await conn.execute(
            "UPDATE eval_runs SET status='failed', error='Timed out' "
            "WHERE status='running' AND started_at < now() - make_interval(mins => $1::int)",
            settings.STALE_JOB_MINUTES,
        )
        # A crash between the DB insert and the Valkey push can leave a job row
        # 'queued' forever, which would block new evaluations (has_active).
        await conn.execute(
            "UPDATE worker_jobs SET status='failed', error='Timed out', finished_at=now() "
            "WHERE type='evaluation' AND status IN ('queued','retry') "
            "AND created_at < now() - make_interval(mins => $1::int)",
            settings.STALE_JOB_MINUTES,
        )


async def cleanup_stale_jobs() -> None:
    """Mark rows interrupted by a restart/crash as failed."""
    await fail_stale_eval_runs()
    async with dbm.connection() as conn:
        await conn.execute(
            "UPDATE documents SET status='failed', error='Timed out (service restarted)' "
            "WHERE status IN ('queued','processing') "
            "AND created_at < now() - make_interval(mins => $1::int)",
            settings.STALE_JOB_MINUTES,
        )
        await conn.execute(
            "UPDATE worker_jobs SET status='failed', error='Timed out (service restarted)', finished_at=now() "
            "WHERE status IN ('queued','retry') AND created_at < now() - make_interval(mins => $1::int)",
            settings.STALE_JOB_MINUTES,
        )


async def execute_job(job_type: str, payload: dict) -> dict:
    """Run one job. Exceptions propagate to the worker so it can retry them."""
    if job_type == "ingest":
        result = await ingest(
            path=payload["path"],
            label=payload.get("label") or "document.pdf",
            stored_path=payload.get("stored_path"),
            uploaded_by=payload.get("uploaded_by"),
            doc_id=payload.get("doc_id"),
            replace=bool(payload.get("replace")),
        )
        log.info("ingest done: %s", result)
        return result
    if job_type == "evaluation":
        run_id = await run_evaluation()
        log.info("evaluation done: run_id=%s", run_id)
        return {"run_id": run_id}
    raise ValueError(f"unknown job type: {job_type}")
