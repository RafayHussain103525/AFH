"""FastAPI application for Fatima Care AI (Pydantic request models).

Only Laravel talks to this service: every route except /health requires the
shared header X-Internal-Token. It is not published on the host.
"""
from __future__ import annotations

import logging
from contextlib import asynccontextmanager

from fastapi import FastAPI, Request
from fastapi.exceptions import RequestValidationError
from fastapi.responses import JSONResponse

import database as dbm
from config import settings
from redis_client import close_redis, get_redis
from routers import admin, chat
from services.gemini_client import FALLBACK_MODELS, MODEL, model_status

log = logging.getLogger("afh.server")


@asynccontextmanager
async def lifespan(app: FastAPI):
    logging.basicConfig(
        level=logging.INFO,
        format="%(asctime)s %(levelname)s %(process)d %(name)s: %(message)s",
    )
    await dbm.init_db()
    await get_redis()  # fail fast if Valkey is unreachable
    try:
        yield
    finally:
        await close_redis()
        await dbm.close_db()


app = FastAPI(title="Fatima Care AI", docs_url=None, redoc_url=None, openapi_url=None, lifespan=lifespan)


@app.exception_handler(RequestValidationError)
async def _validation_error(request: Request, exc: RequestValidationError):
    # Keep the 400 contract Laravel expects (FastAPI defaults to 422 here).
    return JSONResponse({"detail": "Invalid request body"}, status_code=400)


@app.get("/health")
async def health():
    async with dbm.connection() as conn:
        chunks = int(await conn.fetchval("SELECT COUNT(*) FROM chunks") or 0)
        docs = int(await conn.fetchval("SELECT COUNT(*) FROM documents") or 0)
    return {"status": "ok", "chunks": chunks, "documents": docs, "model": MODEL,
            "fallbacks": FALLBACK_MODELS, "model_status": await model_status(),
            "api_workers": settings.API_WORKERS, "job_workers": settings.JOB_WORKERS}


app.include_router(chat.router)
app.include_router(admin.router)
