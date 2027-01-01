"""Pydantic request models for the internal API."""
from __future__ import annotations

from pydantic import BaseModel


class ChatRequest(BaseModel):
    query: str
    session_id: str = "anon"


class IngestRequest(BaseModel):
    path: str
    doc_id: str = ""
    label: str = "document.pdf"
    stored_path: str = ""
    uploaded_by: str = "admin"
    replace: bool = False
