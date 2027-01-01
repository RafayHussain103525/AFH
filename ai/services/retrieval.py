"""Chunk retrieval: pgvector search (keyword fallback) and LLM rerank."""
from __future__ import annotations

import json
import logging
import math
import re

import database as dbm
from config import settings
from services.gemini_client import embed, generate_json

log = logging.getLogger("afh.retrieval")

STOP = set(
    "the and for are was were you your what when where how why does did with from have has had this that these those "
    "can could about our ours will would should they their them there then than into over under all any but not his "
    "her its it is at by be or if do we us i a an of on in to as".split()
)


def _row_meta(row) -> dict:
    raw = row["meta"]
    if isinstance(raw, dict):
        return raw
    try:
        return json.loads(raw or "{}")
    except Exception:
        return {}


def _item(row, meta: dict, score: float) -> dict:
    return {
        "chunk_id": row["id"], "document_id": row["document_id"], "filename": row["filename"],
        "chunk_index": row["chunk_index"], "content": row["content"],
        "page": meta.get("page"), "heading": meta.get("heading"), "score": score,
    }


async def vector_search(qvec: list[float], top_k: int | None = None) -> list[dict]:
    top_k = top_k or settings.TOP_K_RETRIEVE
    async with dbm.connection() as conn:
        rows = await conn.fetch(
            "SELECT c.id, c.document_id, c.chunk_index, c.content, c.meta, d.filename, "
            "       1 - (c.embedding <=> $1::vector) AS score "
            "FROM chunks c JOIN documents d ON d.id = c.document_id "
            "WHERE c.embedding IS NOT NULL "
            "ORDER BY c.embedding <=> $1::vector LIMIT $2",
            dbm.vector_literal(qvec), top_k,
        )
    return [_item(row, _row_meta(row), float(row["score"] or 0.0)) for row in rows]


def keyword_search(query: str, rows, top_k: int | None = None) -> list[dict]:
    top_k = top_k or settings.TOP_K_RETRIEVE
    terms = [t for t in re.findall(r"[a-z0-9]{3,}", query.lower()) if t not in STOP]
    if not terms:
        return []
    scored = []
    for row in rows:
        low = str(row["content"] or "").lower()
        score = 0.0
        for t in terms:
            hits = low.count(t)
            if hits:
                score += (1 + math.log(hits)) * (1 + len(t) / 8)
        if not score:
            continue
        scored.append(_item(row, _row_meta(row), score / 10))
    scored.sort(key=lambda c: c["score"], reverse=True)
    return scored[:top_k]


async def keyword_search_db(query: str, top_k: int | None = None) -> list[dict]:
    top_k = top_k or settings.TOP_K_RETRIEVE
    terms = [t for t in re.findall(r"[a-z0-9]{3,}", query.lower()) if t not in STOP]
    if not terms:
        return []
    tsquery = " or ".join(terms)
    async with dbm.connection() as conn:
        rows = await conn.fetch(
            "SELECT c.id, c.document_id, c.chunk_index, c.content, c.meta, d.filename, "
            "       ts_rank(to_tsvector('english', c.content), websearch_to_tsquery('english', $1)) AS score "
            "FROM chunks c JOIN documents d ON d.id = c.document_id "
            "WHERE to_tsvector('english', c.content) @@ websearch_to_tsquery('english', $1) "
            "ORDER BY score DESC LIMIT $2",
            tsquery, top_k,
        )
    return [_item(row, _row_meta(row), float(row["score"] or 0.0)) for row in rows]


async def rerank(query: str, chunks: list[dict]) -> list[dict]:
    final_k = settings.TOP_K_FINAL
    if len(chunks) <= final_k:
        return chunks[:final_k]
    try:
        numbered = "\n\n".join(f"[{i}] {c['content'][:1000]}" for i, c in enumerate(chunks))
        data = await generate_json(
            f"You are a relevance-scoring engine for a hospital knowledge base. Given a QUERY and numbered PASSAGES, "
            f"score how well each passage helps answer the query.\n\nQUERY: {query}\n\nPASSAGES:\n{numbered}\n\n"
            f'Respond ONLY as JSON: {{"rankings": [{{"index": 0, "score": 8}}]}} covering every passage index 0-{len(chunks) - 1}.',
            system="You output valid JSON only. No prose.",
            max_tokens=1200,
        )
        scored = []
        for r in (data or {}).get("rankings", []):
            try:
                i = int(r.get("index"))
            except Exception:
                continue
            if 0 <= i < len(chunks):
                item = dict(chunks[i])
                item["rerank_score"] = float(r.get("score") or 0)
                scored.append(item)
        if not scored:
            return chunks[:final_k]
        scored.sort(key=lambda c: c.get("rerank_score", 0), reverse=True)
        return scored[:final_k]
    except Exception as e:
        log.warning("rerank failed: %s", str(e)[:120])
        return chunks[:final_k]


async def retrieve(query: str) -> tuple[list[dict], str]:
    """Return the top chunks for a query and the retrieval mode used."""
    mode = "vector"
    try:
        [qvec] = await embed([query], "RETRIEVAL_QUERY")
        candidates = await vector_search(qvec, settings.TOP_K_RETRIEVE)
    except Exception as e:
        mode = "keyword"
        log.warning("embeddings unavailable, keyword retrieval: %s", str(e)[:120])
        candidates = await keyword_search_db(query, settings.TOP_K_RETRIEVE)
    chunks = await rerank(query, candidates) if candidates else []
    return chunks, mode
