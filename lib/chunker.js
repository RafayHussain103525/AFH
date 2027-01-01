/**
 * Section-aware chunker for the AFH dossier.
 *
 * Input is the structured text produced by scripts/extract_pdf.py:
 *   pages separated by \f, "# Chapter" / "## Section" headings,
 *   tables already flattened to one self-describing line per row.
 *
 * Strategy
 *  1. Walk the document and cut it into sections at every heading.
 *     A chunk never spans two sections, so retrieval returns coherent context.
 *  2. Inside a section, pack whole blocks (paragraphs / table rows) up to
 *     MAX_CHUNK_CHARS. Over-long paragraphs are split on sentence boundaries.
 *  3. Consecutive chunks of the same section overlap by ~CHUNK_OVERLAP chars
 *     (whole sentences / rows), so a fact on a boundary is in both.
 *  4. Tiny sections are merged with the next section of the same chapter.
 *  5. Every chunk is prefixed with "Chapter › Section (p. N)" — that header is
 *     embedded too, which strongly helps the vector search.
 *
 * Optional: CHUNK_STRATEGY=semantic additionally splits each section at
 * embedding-similarity breakpoints (port of the reference backend's
 * SemanticSplitterNodeParser) — costs one embedding per sentence.
 */

const MAX = Number(process.env.MAX_CHUNK_CHARS || 1500);
const MIN = Number(process.env.MIN_CHUNK_CHARS || 350);
const OVERLAP = Number(process.env.CHUNK_OVERLAP || 250);
const SEMANTIC_PCTL = Number(process.env.SEMANTIC_PERCENTILE || 90);

const splitSentences = (text) =>
  (text.match(/[^.!?]+(?:[.!?]+["')\]]*(?:\s*\[S\d+\])*)+\s*|[^.!?]+$/g) || [text])
    .map((s) => s.trim())
    .filter(Boolean);

/** Break one block into pieces no longer than MAX (sentence boundaries, then hard cut). */
function splitLong(text) {
  if (text.length <= MAX) return [text];
  const out = [];
  let buf = "";
  for (const s of splitSentences(text)) {
    if (s.length > MAX) {
      if (buf) { out.push(buf); buf = ""; }
      for (let i = 0; i < s.length; i += MAX) out.push(s.slice(i, i + MAX));
    } else if (buf && buf.length + s.length + 1 > MAX) {
      out.push(buf);
      buf = s;
    } else {
      buf = buf ? `${buf} ${s}` : s;
    }
  }
  if (buf) out.push(buf);
  return out;
}

/** Tail of a chunk (whole sentences / lines) used as overlap for the next one. */
function tailOverlap(text) {
  if (OVERLAP <= 0) return "";
  const units = text.includes("\n") ? text.split("\n") : splitSentences(text);
  const picked = [];
  let len = 0;
  for (let i = units.length - 1; i > 0; i--) {
    const u = units[i].trim();
    if (!u) continue;
    if (len + u.length > OVERLAP && picked.length) break;
    if (u.length > OVERLAP * 1.6) break;
    picked.unshift(u);
    len += u.length + 1;
  }
  return picked.join(text.includes("\n") ? "\n" : " ");
}

/** Parse the structured text into sections of blocks. */
export function parseSections(rawText) {
  const text = rawText.replace(/\r/g, "").replace(/ /g, " ");
  const sections = [];
  let chapter = "Ali Fatima Hospital — overview";
  let current = null;

  const open = (title, page, level) => {
    current = { chapter, section: level === 2 ? title : null, page, blocks: [] };
    sections.push(current);
  };
  open(chapter, 1, 1);

  text.split("\f").forEach((pageText, idx) => {
    const page = idx + 1;
    for (const raw of pageText.split(/\n{2,}/)) {
      const block = raw.replace(/[ \t]+\n/g, "\n").trim();
      if (!block) continue;
      const h = /^(#{1,2})\s+(.+)$/.exec(block);
      if (h && !block.includes("\n")) {
        if (h[1] === "#") { chapter = h[2].trim(); open(chapter, page, 1); }
        else open(h[2].trim(), page, 2);
        continue;
      }
      // table rows arrive as one block of "- ..." lines: keep each row separate
      if (/^- /m.test(block) && block.split("\n").every((l) => l.startsWith("- "))) {
        for (const row of block.split("\n")) current.blocks.push({ text: row, page, row: true });
      } else {
        current.blocks.push({ text: block.replace(/\s*\n\s*/g, " "), page });
      }
    }
  });

  return sections.filter((s) => s.blocks.length);
}

const titleOf = (s) => (s.section ? `${s.chapter} › ${s.section}` : s.chapter);

/** Pack a list of blocks into overlapping chunks no larger than MAX. */
function packBlocks(blocks) {
  const pieces = [];
  for (const b of blocks) {
    for (const p of splitLong(b.text)) pieces.push({ text: p, page: b.page, row: b.row });
  }
  const chunks = [];
  let buf = null;
  for (const p of pieces) {
    const sep = p.row || buf?.lastRow ? "\n" : "\n\n";
    if (buf && buf.text.length + sep.length + p.text.length > MAX) {
      chunks.push(buf);
      const carry = tailOverlap(buf.text);
      buf = carry && carry.length + p.text.length + 2 <= MAX
        ? { text: `${carry}\n${p.text}`, page: p.page, lastRow: p.row }
        : { text: p.text, page: p.page, lastRow: p.row };
      continue;
    }
    if (!buf) buf = { text: p.text, page: p.page, lastRow: p.row };
    else { buf.text += sep + p.text; buf.lastRow = p.row; }
  }
  if (buf) chunks.push(buf);
  return chunks;
}

function finalize(groups) {
  // groups: [{ title, chapter, text, page }]
  const merged = [];
  for (const g of groups) {
    const prev = merged[merged.length - 1];
    if (
      prev && prev.chapter === g.chapter &&
      (prev.text.length < MIN || g.text.length < MIN) &&
      prev.text.length + g.text.length + 40 <= MAX
    ) {
      prev.text += g.title !== prev.title ? `\n\n${g.title.split(" › ").pop()}:\n${g.text}` : `\n\n${g.text}`;
      continue;
    }
    merged.push({ ...g });
  }
  return merged
    .filter((c) => c.text.trim().length >= 40)
    .map((c, i) => ({
      content: `${c.title} (p. ${c.page})\n${c.text.trim()}`,
      page: c.page,
      heading: c.title,
      index: i,
    }));
}

export function chunkDocument(rawText) {
  const groups = [];
  for (const s of parseSections(rawText)) {
    for (const c of packBlocks(s.blocks)) {
      groups.push({ title: titleOf(s), chapter: s.chapter, text: c.text, page: c.page });
    }
  }
  return finalize(groups);
}

/* ---------------- optional semantic refinement ---------------- */

function cosineDistance(a, b) {
  let dot = 0, na = 0, nb = 0;
  const n = Math.min(a.length, b.length);
  for (let i = 0; i < n; i++) { dot += a[i] * b[i]; na += a[i] * a[i]; nb += b[i] * b[i]; }
  return 1 - dot / (Math.sqrt(na) * Math.sqrt(nb) || 1);
}

function percentile(values, p) {
  if (!values.length) return 0;
  const sorted = [...values].sort((a, b) => a - b);
  return sorted[Math.min(sorted.length - 1, Math.round((p / 100) * (sorted.length - 1)))];
}

/**
 * Same section boundaries as chunkDocument, but long prose sections are also
 * cut where neighbouring sentences drift apart semantically.
 */
export async function chunkDocumentSemantic(rawText, embedTexts) {
  const sections = parseSections(rawText);
  const units = [];
  sections.forEach((s, si) => {
    for (const b of s.blocks) {
      const parts = b.row ? [b.text] : splitSentences(b.text);
      parts.forEach((t) => units.push({ si, text: t, page: b.page, row: b.row }));
    }
  });
  const vectors = await embedTexts(units.map((u) => u.text));
  if (!vectors || vectors.length !== units.length) return chunkDocument(rawText);

  const dists = [];
  for (let i = 1; i < units.length; i++) {
    if (units[i].si === units[i - 1].si) dists.push(cosineDistance(vectors[i - 1], vectors[i]));
  }
  const threshold = percentile(dists, SEMANTIC_PCTL);

  const groups = [];
  let cur = [];
  const flush = () => {
    if (!cur.length) return;
    const s = sections[cur[0].si];
    const blocks = cur.map((u) => ({ text: u.text, page: u.page, row: u.row }));
    for (const c of packBlocks(blocks)) groups.push({ title: titleOf(s), chapter: s.chapter, text: c.text, page: c.page });
    cur = [];
  };
  units.forEach((u, i) => {
    if (i > 0) {
      const prev = units[i - 1];
      const curLen = cur.reduce((n, x) => n + x.text.length, 0);
      if (prev.si !== u.si || (cosineDistance(vectors[i - 1], vectors[i]) > threshold && curLen >= MIN)) flush();
    }
    cur.push(u);
  });
  flush();
  return finalize(groups);
}
