# Fatima Care AI — async Python RAG service (internal only, port 8001)
FROM python:3.12-slim

ENV PYTHONDONTWRITEBYTECODE=1 \
    PYTHONUNBUFFERED=1 \
    AFH_DATA=/data \
    AFH_CORPUS=/app/corpus

WORKDIR /app

RUN apt-get update \
 && apt-get install -y --no-install-recommends libgl1 libglib2.0-0 \
 && rm -rf /var/lib/apt/lists/*

COPY ai/requirements.txt ./
RUN pip install --no-cache-dir -r requirements.txt

COPY ai/ ./
COPY corpus/ /app/corpus/

RUN mkdir -p /data && chmod 777 /data

EXPOSE 8001

HEALTHCHECK --interval=30s --timeout=5s --start-period=20s \
  CMD python -c "import urllib.request,sys; sys.exit(0 if urllib.request.urlopen('http://127.0.0.1:8001/health', timeout=4).status==200 else 1)"

# AFH_API_WORKERS is clamped to 1..5 in config.py (default 2).
CMD ["sh", "-c", "exec uvicorn main:app --host 0.0.0.0 --port 8001 --workers ${AFH_API_WORKERS:-2}"]
