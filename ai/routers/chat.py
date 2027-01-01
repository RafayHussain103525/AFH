"""Public chat endpoint: streams Server-Sent Events from the RAG pipeline."""
from __future__ import annotations

import json
import logging
import re
import uuid

from fastapi import APIRouter, Depends, Request
from fastapi.responses import JSONResponse, StreamingResponse

from auth import require_token
from config import settings
from rate_limit import limiter
from schemas import ChatRequest
from services.gemini_client import MODEL, model_status
from services.rag_pipeline import prepare, run_chat, stream_answer

log = logging.getLogger("afh.chat")
router = APIRouter(tags=["chat"], dependencies=[Depends(require_token)])
SESSION_RE = re.compile(r"^[A-Za-z0-9_-]{1,64}$")


def _client_key(request: Request) -> str:
    # Laravel forwards the real client address in this header; otherwise the
    # TCP peer (all traffic comes from the web container, so that is never useful).
    real = request.headers.get("x-client-ip", "").strip()
    if real and re.fullmatch(r"[0-9a-fA-F:.]{2,45}", real):
        return real
    return request.client.host if request.client else "unknown"


@router.post("/chat")
async def chat(request: Request, payload: ChatRequest, stream: int = 1):
    if not await limiter.hit("chat:" + _client_key(request), settings.CHAT_LIMIT_PER_MINUTE, 60):
        return JSONResponse({"detail": "Too many messages — please wait a minute."}, status_code=429)

    query = payload.query.strip()[: settings.MAX_QUERY_CHARS]
    session_id = payload.session_id.strip()[:64] or "anon"
    if not SESSION_RE.match(session_id):
        session_id = "anon"
    if not query:
        return JSONResponse({"detail": "A question is required"}, status_code=400)

    if stream == 0:
        try:
            result = await run_chat(query, session_id)
            return {"status": "completed", "result": result}
        except Exception as e:
            log.warning("chat failed: %s", str(e)[:200])
            return JSONResponse(
                {"status": "failed", "message": "The AI assistant is unavailable right now. Please call 042-35459806."},
                status_code=503,
            )

    job_id = uuid.uuid4().hex

    async def gen():
        yield f"event: meta\ndata: {json.dumps({'job_id': job_id, 'model': MODEL, 'chain': await model_status()})}\n\n"
        try:
            prepared = await prepare(query, session_id)
            sources = [{"title": c.get("heading") or c["filename"], "page": c.get("page"), "file": c["filename"],
                        "score": round(float(c.get("rerank_score", c.get("score", 0)) or 0), 2)}
                       for c in prepared["chunks"]]
            yield f"event: sources\ndata: {json.dumps(sources)}\n\n"
            async for evt in stream_answer(prepared, query, session_id):
                if evt["type"] == "token":
                    yield f"event: token\ndata: {json.dumps({'t': evt['value']})}\n\n"
                elif evt["type"] == "done":
                    yield f"event: done\ndata: {json.dumps(evt['payload'])}\n\n"
                elif evt["type"] == "judge":
                    yield f"event: judge\ndata: {json.dumps(evt['verdict'])}\n\n"
        except Exception as e:
            log.warning("stream failed: %s", str(e)[:200])
            msg = ("I could not reach the knowledge base just now. Please call 042-35459806 or use the contact form, "
                   "and our team will help you directly.")
            yield f"event: error\ndata: {json.dumps({'message': msg})}\n\n"

    return StreamingResponse(gen(), media_type="text/event-stream; charset=utf-8",
                             headers={"Cache-Control": "no-cache, no-transform", "X-Accel-Buffering": "no"})
