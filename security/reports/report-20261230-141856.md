# AFH security report — 2026-12-30T09:18:56Z

Target: `http://127.0.0.1:4500` · duration 93.9s

| Severity | Count |
|---|---|
| critical | 0 |
| high | 0 |
| medium | 0 |
| low | 0 |
| info | 2 |

## Findings

### 1. [INFO] Lead form accepted a script-bearing probe for storage

- Level: 3 (xss)
- Endpoint: `/api/lead`
- Evidence: POST /api/lead -> 201
- Fix: Input is stored with tags stripped and escaped on output; verify in the admin view.

### 2. [INFO] Oversized chat payload accepted

- Level: 4 (chatbot)
- Endpoint: `/api/chat`
- Evidence: -> 200
- Fix: Cap query length at the edge (1200 chars).
