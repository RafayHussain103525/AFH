"""Structure-preserving PDF -> text extraction (port of scripts/extract_pdf.py)."""
from __future__ import annotations

import re

FURNITURE = re.compile(
    r"^(Ali Fatima Hospital \(AFH\) - Organizational Intelligence Dossier|Open-Source Intelligence Compilation\b.*)$"
)


def _undouble(tok: str) -> str:
    if len(tok) >= 4 and len(tok) % 2 == 0 and all(tok[i] == tok[i + 1] for i in range(0, len(tok), 2)):
        return tok[::2]
    return tok


def clean(s: str) -> str:
    s = (s or "").replace("\u00a0", " ").replace("\ufffd", "-").replace("\u02bc", "'")
    s = re.sub(r"\s+", " ", s).strip()
    s = " ".join(_undouble(t) for t in s.split(" "))
    if re.fullmatch(r"(\S )+\S", s):
        s = re.sub(r"(?<=\S) (?=\S( |$))", "", s)
    return s


def render_table(rows) -> list[str]:
    rows = [[clean(c) for c in r] for r in rows if r and any(clean(c) for c in r)]
    if not rows:
        return []
    width = max(len(r) for r in rows)
    rows = [r + [""] * (width - len(r)) for r in rows]
    if len(rows) == 1:
        return [f"- {c}" for c in rows[0] if c]
    header, body = rows[0], rows[1:]
    if width == 1:
        return [f"- {r[0]}" for r in rows if r[0]]
    out = []
    for r in body:
        cells = [f"{h}: {v}" if h else v for h, v in zip(header, r) if v]
        if cells:
            out.append("- " + " | ".join(cells))
    return out


def _inside(line, box) -> bool:
    x0, top, x1, bottom = box
    cy = (line["top"] + line["bottom"]) / 2
    cx = (line["x0"] + line["x1"]) / 2
    return x0 - 2 <= cx <= x1 + 2 and top - 2 <= cy <= bottom + 2


def page_items(page, page_no: int):
    items = []
    tables = [] if page_no == 1 else page.find_tables()
    boxes = [t.bbox for t in tables]
    for t in tables:
        lines = render_table(t.extract())
        if lines:
            items.append((t.bbox[1], "table", "\n".join(lines)))

    prev = None
    for ln in page.extract_text_lines(return_chars=True):
        if any(_inside(ln, b) for b in boxes):
            continue
        text = clean(ln["text"])
        if not text or FURNITURE.match(text) or re.fullmatch(r"[ivx\d]{1,3}", text):
            continue
        ch = ln["chars"][0]
        size = round(ch["size"], 1)
        bold = "Bold" in ch["fontname"]
        if size <= 7.6:
            continue
        if bold and size >= 18:
            kind = "h1"
        elif bold and 12 <= size < 18:
            kind = "h2"
        else:
            kind = "body"
        if (prev and prev["kind"] == kind and abs(prev["size"] - size) < 0.6
                and ln["top"] - prev["bottom"] < size * 0.9):
            prev["text"] += " " + text
            prev["bottom"] = ln["bottom"]
            continue
        prev = {"top": ln["top"], "bottom": ln["bottom"], "kind": kind, "size": size, "text": text}
        items.append(prev)

    out = []
    for it in items:
        out.append(it if isinstance(it, tuple) else (it["top"], it["kind"], it["text"]))
    out.sort(key=lambda x: x[0])
    return out


def extract_text(path: str) -> str:
    """Blocking PDF extraction — call it through asyncio.to_thread()."""
    import pdfplumber

    pages = []
    with pdfplumber.open(path) as pdf:
        if len(pdf.pages) > 400:
            raise ValueError("PDF has too many pages (max 400)")
        for i, page in enumerate(pdf.pages, start=1):
            parts = []
            in_toc = False
            for _, kind, text in page_items(page, i):
                if kind == "h1":
                    in_toc = text.lower() == "table of contents"
                if in_toc:
                    continue
                if kind == "h1":
                    parts.append(f"# {text}")
                elif kind == "h2":
                    parts.append(f"## {text}")
                else:
                    parts.append(text)
            pages.append("\n\n".join(parts))
    return "\f".join(pages)
