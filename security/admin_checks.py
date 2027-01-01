"""Level 6 — authenticated admin-surface attacks for the AFH security agent.

These checks sign in with the admin account (passed by the caller), then try to
break the dashboard: CSRF-less writes, disguised uploads, aspect-ratio bypass,
slug path traversal, stored XSS in the content editor, deleting built-in media,
unknown record ids and session reuse after logout.
"""
from __future__ import annotations

import asyncio
import re
import struct
import zlib


def make_png(w: int, h: int, rgb=(120, 120, 120)) -> bytes:
    raw = b"".join(b"\x00" + bytes(rgb) * w for _ in range(h))

    def chunk(tag: bytes, data: bytes) -> bytes:
        return struct.pack(">I", len(data)) + tag + data + struct.pack(">I", zlib.crc32(tag + data) & 0xFFFFFFFF)

    return (b"\x89PNG\r\n\x1a\n" + chunk(b"IHDR", struct.pack(">IIBBBBB", w, h, 8, 2, 0, 0, 0))
            + chunk(b"IDAT", zlib.compress(raw, 9)) + chunk(b"IEND", b""))


async def run_admin_checks(agent, user: str, password: str) -> None:
    # the login throttle used in level 2 needs to cool down first
    await asyncio.sleep(62)

    login = await agent.get("/admin/login")
    m = re.search(r'name="_token"\s+value="([^"]+)"', login.text)
    token = m.group(1) if m else ""
    r = await agent.post("/admin/login", data={"username": user, "password": password, "_token": token})
    loc = r.headers.get("location", "")
    if r.status_code not in (302, 303) or "/admin" not in loc or "/login" in loc:
        agent.add(6, "auth", "info", "Authenticated checks skipped — could not sign in with the supplied admin account",
                  f"POST /admin/login -> {r.status_code} {loc}", "Pass --user and --pass to test the admin surface.", "/admin/login")
        return

    content_page = await agent.get("/admin/content")
    m = re.search(r'name="_token"\s+value="([^"]+)"', content_page.text)
    hdr = {"X-CSRF-TOKEN": m.group(1) if m else ""}

    # 1. CSRF-less state change must be rejected (419 / 403), not accepted
    r = await agent.post("/admin/media", headers={"X-CSRF-TOKEN": ""},
                         data={"title": "csrf-probe", "alt": "x", "slot": "square"})
    if r.status_code not in (403, 419):
        agent.add(6, "csrf", "high", "Admin POST accepted without a CSRF token",
                  f"POST /admin/media without token -> {r.status_code}", "Keep VerifyCsrfToken on all admin routes.", "/admin/media")

    # 2. PHP payload disguised as an image
    evil = {"title": "evil", "alt": "evil", "slot": "square", "slug": "sec-evil"}
    r = await agent.post("/admin/media", headers=hdr, data=evil,
                         files={"image": ("evil.jpg", b"<?php echo 1; ?>", "image/jpeg")})
    page = await agent.get("/admin/media")
    if "/media/sec-evil/" in page.text:
        agent.add(6, "upload", "critical", "PHP payload accepted as an image upload",
                  "a .jpg containing PHP was stored as sec-evil", "Check the real image type with getimagesize and re-encode.", "/admin/media")

    # 3. aspect-ratio checker: a 10:1 strip must not fit the square slot
    strip = make_png(1000, 100)
    r = await agent.post("/admin/media", headers=hdr,
                         data={"title": "strip", "alt": "strip", "slot": "square", "slug": "sec-strip"},
                         files={"image": ("strip.png", strip, "image/png")})
    page = await agent.get("/admin/media")
    if "/media/sec-strip/" in page.text:
        agent.add(6, "validation", "medium", "Aspect-ratio checker accepted a 10:1 image for a square slot",
                  "POST /admin/media stored sec-strip (1000x100 in slot square)", "Enforce the slot ratio on upload.", "/admin/media")

    # 4. slug path traversal
    sq = make_png(800, 800)
    r = await agent.post("/admin/media", headers=hdr,
                         data={"title": "trav", "alt": "trav", "slot": "square", "slug": "../../evil"},
                         files={"image": ("sq.png", sq, "image/png")})
    page = await agent.get("/admin/media")
    # a rejected upload may be echoed back inside the form (old() input, escaped);
    # only a stored card means the traversal value got through
    stored = ('data-media-slug="../../evil"' in page.text) or ("<b>trav</b>" in page.text)
    if stored:
        agent.add(6, "traversal", "high", "Media slug accepted directory traversal characters",
                  "slug ../../evil was stored as a media row", "Restrict the slug to [a-z0-9-].", "/admin/media")

    # 5. a valid square upload must work, then be removed
    r = await agent.post("/admin/media", headers=hdr,
                         data={"title": "Security test square", "alt": "Security test", "slot": "square", "slug": "sec-test"},
                         files={"image": ("sq.png", sq, "image/png")})
    page = await agent.get("/admin/media")
    if "/media/sec-test/" not in page.text:
        agent.add(6, "agent", "info", "A valid square upload did not appear in the media library",
                  f"POST /admin/media -> {r.status_code}", "Check the media upload flow.", "/admin/media")
    else:
        # delete the test picture through its own card
        cm = re.search(r'data-media-id="(\d+)" data-media-slug="sec-test"', page.text)
        if cm:
            await agent.post(f"/admin/media/{cm.group(1)}", headers=hdr, data={"_method": "DELETE"})
            after = await agent.get("/admin/media")
            if 'data-media-slug="sec-test"' in after.text:
                agent.add(6, "integrity", "medium", "Uploaded test picture could not be deleted",
                          f"DELETE /admin/media/{cm.group(1)} did not remove sec-test", "Check the destroy action.", "/admin/media")

    # 6. stored XSS through the content editor
    marker = "sec-xss-probe"
    await agent.post("/admin/content", headers=hdr,
                     data={"blocks[home.hero.eyebrow]": "<script>alert('" + marker + "')</script>Safe"})
    home = await agent.get("/")
    if "alert('" + marker + "')" in home.text and "<script>alert" in home.text:
        agent.add(6, "xss", "high", "Content editor stored a raw <script> tag on the home page",
                  "script reflected unescaped in the hero eyebrow", "Whitelist inline tags and strip event handlers.", "/admin/content")
    # restore the original text
    await agent.post("/admin/content", headers=hdr,
                     data={"blocks[home.hero.eyebrow]": "Madinah Foundation · Teaching hospital of AUMDC"})

    # 7. built-in media must not be deletable
    await agent.post("/admin/media/1", headers=hdr, data={"_method": "DELETE"})
    mp = await agent.get("/media/hospital-hero/1600.webp")
    if not mp.content[:4] == b"RIFF":
        agent.add(6, "integrity", "high", "Built-in picture deleted through the admin",
                  "hospital-hero no longer served after DELETE /admin/media/1", "Refuse deletion of seed media.", "/admin/media")

    # 8. unknown ids must return 404, not 500
    for path in ("/admin/news/99999/edit", "/admin/news/99999"):
        r = await agent.get(path)
        if r.status_code >= 500:
            agent.add(6, "validation", "medium", "Unknown record id causes a 5xx error",
                      f"GET {path} -> {r.status_code}", "Let the route model binding return 404.", path)

    # 9. after logout the admin area closes again
    await agent.post("/admin/logout", headers=hdr, data={"_method": "POST"})
    r = await agent.get("/admin")
    if r.status_code == 200:
        agent.add(6, "session", "high", "Admin area still reachable after sign out",
                  "GET /admin -> 200 after logout", "Invalidate the session on logout.", "/admin")
