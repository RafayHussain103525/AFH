FROM oven/bun:1

# python + pdfplumber: structure-aware PDF extraction used by scripts/ingest.mjs
RUN apt-get update \
 && apt-get install -y --no-install-recommends python3 python3-pip \
 && pip3 install --no-cache-dir --break-system-packages pdfplumber \
 && rm -rf /var/lib/apt/lists/*

WORKDIR /app
COPY package.json server.js ./
COPY lib ./lib
COPY scripts ./scripts
COPY public ./public
COPY corpus ./corpus
# snapshot of the current knowledge base; copied into the data volume on first start only
COPY data ./seed

ENV HOST=0.0.0.0 AFH_PORT=4500 PYTHON=python3
EXPOSE 4500

HEALTHCHECK --interval=30s --timeout=5s --start-period=15s \
  CMD bun -e "fetch('http://127.0.0.1:4500/api/health').then(r=>process.exit(r.ok?0:1)).catch(()=>process.exit(1))"

CMD ["sh", "-c", "mkdir -p data && { [ -f data/afh.db ] || cp -r seed/. data/; } && exec bun server.js"]
