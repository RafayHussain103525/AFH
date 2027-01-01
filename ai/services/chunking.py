"""Section-aware chunker."""
from __future__ import annotations

import re

from config import settings

MAX = settings.MAX_CHUNK_CHARS
MIN = settings.MIN_CHUNK_CHARS
OVERLAP = settings.CHUNK_OVERLAP

_SENT_RE = re.compile(r'[^.!?]+(?:[.!?]+["\')\]]*(?:\s*\[S\d+\])*)+\s*|[^.!?]+$')


def split_sentences(text: str) -> list[str]:
    return [s.strip() for s in _SENT_RE.findall(text) if s.strip()]


def split_long(text: str) -> list[str]:
    if len(text) <= MAX:
        return [text]
    out: list[str] = []
    buf = ""
    for s in split_sentences(text):
        if len(s) > MAX:
            if buf:
                out.append(buf)
                buf = ""
            for i in range(0, len(s), MAX):
                out.append(s[i:i + MAX])
        elif buf and len(buf) + len(s) + 1 > MAX:
            out.append(buf)
            buf = s
        else:
            buf = f"{buf} {s}" if buf else s
    if buf:
        out.append(buf)
    return out


def tail_overlap(text: str) -> str:
    if OVERLAP <= 0:
        return ""
    sep = "\n" if "\n" in text else " "
    units = text.split("\n") if "\n" in text else split_sentences(text)
    picked: list[str] = []
    length = 0
    for i in range(len(units) - 1, 0, -1):
        u = units[i].strip()
        if not u:
            continue
        if length + len(u) > OVERLAP and picked:
            break
        if len(u) > OVERLAP * 1.6:
            break
        picked.insert(0, u)
        length += len(u) + 1
    return sep.join(picked)


def parse_sections(raw: str) -> list[dict]:
    text = raw.replace("\r", "").replace("\u00a0", " ")
    sections: list[dict] = []
    chapter = "Ali Fatima Hospital — overview"
    current: dict | None = None

    def open_section(title: str, page: int, level: int) -> None:
        nonlocal current
        current = {"chapter": chapter, "section": title if level == 2 else None, "page": page, "blocks": []}
        sections.append(current)

    open_section(chapter, 1, 1)

    for idx, page_text in enumerate(text.split("\f")):
        page = idx + 1
        for raw_block in re.split(r"\n{2,}", page_text):
            block = re.sub(r"[ \t]+\n", "\n", raw_block).strip()
            if not block:
                continue
            h = re.match(r"^(#{1,2})\s+(.+)$", block)
            if h and "\n" not in block:
                if h.group(1) == "#":
                    chapter = h.group(2).strip()
                    open_section(chapter, page, 1)
                else:
                    open_section(h.group(2).strip(), page, 2)
                continue
            lines = block.split("\n")
            if all(l.startswith("- ") for l in lines):
                for row in lines:
                    current["blocks"].append({"text": row, "page": page, "row": True})
            else:
                current["blocks"].append({"text": re.sub(r"\s*\n\s*", " ", block), "page": page, "row": False})

    return [s for s in sections if s["blocks"]]


def _title(s: dict) -> str:
    return f"{s['chapter']} › {s['section']}" if s["section"] else s["chapter"]


def _pack_blocks(blocks: list[dict]) -> list[dict]:
    pieces = []
    for b in blocks:
        for p in split_long(b["text"]):
            pieces.append({"text": p, "page": b["page"], "row": b.get("row", False)})
    chunks: list[dict] = []
    buf: dict | None = None
    for p in pieces:
        sep = "\n" if (p["row"] or (buf and buf.get("lastRow"))) else "\n\n"
        if buf and len(buf["text"]) + len(sep) + len(p["text"]) > MAX:
            chunks.append(buf)
            carry = tail_overlap(buf["text"])
            if carry and len(carry) + len(p["text"]) + 2 <= MAX:
                buf = {"text": f"{carry}\n{p['text']}", "page": p["page"], "lastRow": p["row"]}
            else:
                buf = {"text": p["text"], "page": p["page"], "lastRow": p["row"]}
            continue
        if buf is None:
            buf = {"text": p["text"], "page": p["page"], "lastRow": p["row"]}
        else:
            buf["text"] += sep + p["text"]
            buf["lastRow"] = p["row"]
    if buf:
        chunks.append(buf)
    return chunks


def _finalize(groups: list[dict]) -> list[dict]:
    merged: list[dict] = []
    for g in groups:
        prev = merged[-1] if merged else None
        if (prev and prev["chapter"] == g["chapter"]
                and (len(prev["text"]) < MIN or len(g["text"]) < MIN)
                and len(prev["text"]) + len(g["text"]) + 40 <= MAX):
            if g["title"] != prev["title"]:
                prev["text"] += f"\n\n{g['title'].split(' › ')[-1]}:\n{g['text']}"
            else:
                prev["text"] += f"\n\n{g['text']}"
            continue
        merged.append(dict(g))
    out = []
    for i, c in enumerate([c for c in merged if len(c["text"].strip()) >= 40]):
        out.append({
            "content": f"{c['title']} (p. {c['page']})\n{c['text'].strip()}",
            "page": c["page"], "heading": c["title"], "index": i,
        })
    return out


def chunk_document(raw: str) -> list[dict]:
    groups: list[dict] = []
    for s in parse_sections(raw):
        for c in _pack_blocks(s["blocks"]):
            groups.append({"title": _title(s), "chapter": s["chapter"], "text": c["text"], "page": c["page"]})
    return _finalize(groups)
