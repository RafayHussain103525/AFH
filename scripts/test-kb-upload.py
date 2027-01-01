"""End-to-end check of the admin PDF upload -> Python chunk/embed -> ready flow.

    python scripts/test-kb-upload.py <admin-password>

Uploads corpus/afh-dossier.pdf under a test label, waits for the document to
become "ready" (chunks counted), then removes it again.
"""
import os
import re
import sys
import time

import httpx

BASE = os.environ.get("AFH_BASE", "http://127.0.0.1:4500")
LABEL = "Upload smoke test (auto-removed)"
pw = sys.argv[1] if len(sys.argv) > 1 else os.environ.get("ADMIN_PASSWORD", "")

c = httpx.Client(base_url=BASE, timeout=180, follow_redirects=False)
r = c.get("/admin/login")
token = re.search(r'name="_token"\s+value="([^"]+)"', r.text).group(1)
r = c.post("/admin/login", data={"username": "admin", "password": pw, "_token": token})
loc = r.headers.get("location", "")
print("login:", r.status_code, loc)
if r.status_code not in (302, 303) or not loc.endswith("/admin"):
    sys.exit("login failed")

r = c.get("/admin/knowledge")
token = re.search(r'name="_token"\s+value="([^"]+)"', r.text).group(1)

with open("corpus/afh-dossier.pdf", "rb") as fh:
    r = c.post("/admin/knowledge/upload",
               data={"label": LABEL, "_token": token},
               files={"document": ("afh-upload-test.pdf", fh, "application/pdf")})
print("upload:", r.status_code, r.headers.get("location", ""))
if r.status_code not in (302, 303):
    print(r.text[:400])
    sys.exit("upload failed")

row = None
for _ in range(80):
    page = c.get("/admin/knowledge").text
    m = re.search(r"<tr>(?:(?!</tr>).)*?" + re.escape(LABEL) + r"(?:(?!</tr>).)*?</tr>", page, re.S)
    if m:
        row = m.group(0)
        text = " ".join(re.sub(r"<[^>]+>", " ", row).split())
        print("row:", text[:160])
        if " ready " in f" {text} " or " failed " in f" {text} ":
            break
    time.sleep(2)
else:
    sys.exit("document did not reach a final status in time")

dm = re.search(r'action="/admin/knowledge/([A-Za-z0-9-]+)"', row or "")
if dm:
    r = c.post(f"/admin/knowledge/{dm.group(1)}", data={"_method": "DELETE", "_token": token})
    print("cleanup:", r.status_code, "removed" if LABEL not in c.get("/admin/knowledge").text else "STILL PRESENT")
else:
    print("cleanup: could not find the document id")
