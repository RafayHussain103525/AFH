"""Internal admin endpoints used by the Laravel dashboard (token protected)."""
from __future__ import annotations

import os
import re
import uuid
from pathlib import Path

from fastapi import APIRouter, Depends, HTTPException
from fastapi.responses import JSONResponse

import database as dbm
import jobs
import worker
from auth import require_token
from config import settings
from schemas import IngestRequest

router = APIRouter(tags=["admin"], dependencies=[Depends(require_token)])
ALLOWED_INGEST_DIRS = [settings.DATA_DIR, settings.CORPUS_DIR]


def _safe_source(path: str) -> Path:
    p = Path(path).resolve()
    if not any(str(p).startswith(str(base) + os.sep) for base in ALLOWED_INGEST_DIRS):
        raise HTTPException(status_code=400, detail="Source path not allowed")
    if not p.exists() or not p.is_file():
        raise HTTPException(status_code=404, detail="Source not found")
    if p.suffix.lower() not in (".pdf", ".txt"):
        raise HTTPException(status_code=400, detail="Only .pdf or .txt sources are supported")
    return p


@router.post("/ingest")
async def ingest_endpoint(payload: IngestRequest):
    doc_id = payload.doc_id.strip()
    if not re.fullmatch(r"[A-Za-z0-9_-]{1,64}", doc_id):
        doc_id = uuid.uuid4().hex
    label = (payload.label[:200] or "document.pdf")
    source = _safe_source(payload.path)
    stored = payload.stored_path or str(source)
    uploaded_by = payload.uploaded_by[:64] or "admin"

    # Ingestion is queued in Valkey and handled by the ai-worker pool.
    job_id = await jobs.enqueue("ingest", {
        "path": str(source), "label": label, "stored_path": stored,
        "uploaded_by": uploaded_by, "doc_id": doc_id, "replace": payload.replace,
    })
    return JSONResponse({"document_id": doc_id, "filename": label, "status": "queued", "job_id": job_id},
                        status_code=202)


@router.post("/ingest/default")
async def ingest_default():
    """Re-index the bundled dossier (corpus/afh-dossier.txt)."""
    corpus = Path(os.environ.get("AFH_CORPUS", str(settings.CORPUS_DIR))) / "afh-dossier.txt"
    if not corpus.exists():
        raise HTTPException(status_code=404, detail="Dossier not found")
    job_id = await jobs.enqueue("ingest", {
        "path": str(corpus), "label": "Ali Fatima Hospital — Intelligence Dossier (Nov 2026)",
        "stored_path": str(corpus), "uploaded_by": "admin", "doc_id": "afh-dossier", "replace": True,
    })
    return JSONResponse({"status": "queued", "job_id": job_id}, status_code=202)


@router.post("/evaluate")
async def evaluate_endpoint():
    """Start an accuracy evaluation run against the fixed question set."""
    await worker.fail_stale_eval_runs()
    async with dbm.connection() as conn:
        running = await conn.fetchrow(
            "SELECT id FROM eval_runs WHERE status='running' ORDER BY started_at DESC LIMIT 1"
        )
        chunks = await conn.fetchval("SELECT COUNT(*) FROM chunks")
    if running:
        return JSONResponse({"status": "running", "run_id": running["id"]}, status_code=409)
    if await jobs.has_active("evaluation"):
        return JSONResponse({"status": "running"}, status_code=409)
    if not chunks:
        return JSONResponse({"detail": "No knowledge base chunks to evaluate against."}, status_code=400)

    job_id = await jobs.enqueue("evaluation", {})
    return JSONResponse({"status": "queued", "job_id": job_id}, status_code=202)
