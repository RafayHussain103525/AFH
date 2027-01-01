"""Ingest a PDF or text file: extract -> chunk -> embed -> store (PostgreSQL)."""
from __future__ import annotations

import asyncio
import json
import os
from pathlib import Path

import database as dbm
from services.chunking import chunk_document
from services.extraction import extract_text
from services.gemini_client import embed


async def ingest(*, path: str, label: str, stored_path: str | None = None,
                 uploaded_by: str | None = None, doc_id: str | None = None,
                 replace: bool = False) -> dict:
    p = Path(path)
    if not p.exists():
        raise FileNotFoundError(f"source not found: {path}")

    if p.suffix.lower() == ".txt":
        text = p.read_text("utf-8")
    elif p.suffix.lower() == ".pdf":
        text = await asyncio.to_thread(extract_text, str(p))
    else:
        raise ValueError("Only .pdf or .txt sources are supported")

    chunks = chunk_document(text)
    if not chunks:
        raise ValueError("No extractable text found in the document")

    doc_id = doc_id or os.urandom(16).hex()
    pages = text.count("\f") + 1

    stored = stored_path or str(p.resolve())
    async with dbm.connection() as conn:
        if replace:
            await conn.execute("DELETE FROM documents WHERE id = $1", doc_id)
        await conn.execute(
            "INSERT INTO documents (id, filename, stored_path, status, page_count, chunk_count, uploaded_by, error) "
            "VALUES ($1, $2, $3, 'processing', $4, 0, $5, NULL) "
            "ON CONFLICT (id) DO UPDATE SET filename = EXCLUDED.filename, stored_path = EXCLUDED.stored_path, "
            "status = 'processing', page_count = EXCLUDED.page_count, chunk_count = 0, "
            "uploaded_by = EXCLUDED.uploaded_by, error = NULL",
            doc_id, label, stored, pages, uploaded_by,
        )

    try:
        vectors = await embed([c["content"] for c in chunks], "RETRIEVAL_DOCUMENT")
        if len(vectors) != len(chunks):
            raise RuntimeError(f"Embedding count mismatch ({len(vectors)}/{len(chunks)})")

        rows = [
            (doc_id, c["index"], c["content"], dbm.vector_literal(v),
             json.dumps({"page": c["page"], "heading": c["heading"], "char_count": len(c["content"])}))
            for c, v in zip(chunks, vectors)
        ]
        async with dbm.connection() as conn:
            async with conn.transaction():
                await conn.execute("DELETE FROM chunks WHERE document_id = $1", doc_id)
                await conn.executemany(
                    "INSERT INTO chunks (document_id, chunk_index, content, embedding, meta) "
                    "VALUES ($1, $2, $3, $4::vector, $5::jsonb)",
                    rows,
                )
                await conn.execute(
                    "UPDATE documents SET status = 'ready', error = NULL, page_count = $1, chunk_count = $2 "
                    "WHERE id = $3",
                    pages, len(chunks), doc_id,
                )
        return {"document_id": doc_id, "filename": label, "pages": pages, "chunks": len(chunks), "status": "ready"}
    except Exception as e:
        async with dbm.connection() as conn:
            await conn.execute(
                "UPDATE documents SET status = 'failed', error = $1, chunk_count = 0 WHERE id = $2",
                str(e)[:500], doc_id,
            )
        raise
