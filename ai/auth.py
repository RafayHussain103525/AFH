"""Internal token authentication shared with the Laravel web app."""
from __future__ import annotations

import hmac

from fastapi import Header, HTTPException

from config import settings


def require_token(x_internal_token: str = Header(default="")) -> None:
    """Every route except /health requires the shared header X-Internal-Token."""
    token = settings.INTERNAL_TOKEN
    if not token or not hmac.compare_digest(x_internal_token, token):
        raise HTTPException(status_code=401, detail="Unauthorized")
