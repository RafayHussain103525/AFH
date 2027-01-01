"""Entry point for the Fatima Care AI service (uvicorn main:app)."""
from __future__ import annotations

from server import app  # noqa: F401  (uvicorn imports this attribute)

if __name__ == "__main__":
    import uvicorn

    from config import settings

    uvicorn.run("main:app", host=settings.HOST, port=settings.PORT, workers=settings.API_WORKERS)
