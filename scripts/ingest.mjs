/**
 * Ingest the AFH dossier into the vector store.
 *   bun scripts/ingest.mjs [path-to-pdf-or-txt] [--label "Ali Fatima Hospital Dossier"]
 *
 * Mirrors backend/services/ingestion.py: create document → extract pages →
 * chunk → embed in batches → mark ready.
 */
import { existsSync, readFileSync } from "node:fs";
import { basename, resolve } from "node:path";
import { chunkDocument, chunkDocumentSemantic } from "../lib/chunker.js";
import { embed } from "../lib/gemini.js";
import { db, encodeVector, q } from "../lib/db.js";

async function run(cmd) {
  const proc = Bun.spawn(cmd, { stdout: "pipe", stderr: "pipe" });
  const out = await new Response(proc.stdout).text();
  const code = await proc.exited;
  if (code !== 0) {
    const err = await new Response(proc.stderr).text();
    throw new Error(`${cmd[0]} failed (${code}): ${err.slice(-300)}`);
  }
  return out;
}

export async function extractText(path) {
  if (/\.txt$/i.test(path)) return readFileSync(path, "utf8");
  if (!/\.pdf$/i.test(path)) throw new Error("Only .pdf or .txt sources are supported");
  // Preferred: structure-aware extraction (headings + tables as rows). Needs `pip install pdfplumber`.
  try {
    const py = process.env.PYTHON || (process.platform === "win32" ? "python" : "python3");
    return await run([py, "-I", resolve(import.meta.dir, "extract_pdf.py"), path]);
  } catch (err) {
    console.warn("[ingest] structured PDF extraction unavailable, falling back to pdftotext:", err.message.slice(0, 160));
  }
  // Fallback: plain reading-order text. NOT -layout: that interleaves table columns.
  const proc = Bun.spawn(["pdftotext", "-enc", "UTF-8", path, "-"], { stdout: "pipe", stderr: "pipe" });
  const out = await new Response(proc.stdout).text();
  const code = await proc.exited;
  if (code !== 0) {
    const err = await new Response(proc.stderr).text();
    throw new Error(`pdftotext failed (${code}): ${err.slice(0, 200)}`);
  }
  return out;
}

export async function ingest({ path, label, storedPath = null, uploadedBy = null, docId = null, replace = false }) {
  const text = await extractText(path);
  // Section-aware chunking is the default. CHUNK_STRATEGY=semantic also splits
  // sections at embedding breakpoints (one embedding call per sentence).
  const chunks =
    process.env.CHUNK_STRATEGY === "semantic"
      ? await chunkDocumentSemantic(text, (texts) => embed(texts, "RETRIEVAL_DOCUMENT"))
      : chunkDocument(text);
  if (!chunks.length) throw new Error("No extractable text found in the document");

  const id = docId || crypto.randomUUID();
  const filename = label || basename(path);
  const pages = text.split("\f").length;

  if (replace) {
    q.deleteDocument.run(id);
  }
  q.insertDocument.run({
    $id: id, $filename: filename, $stored_path: storedPath || resolve(path),
    $status: "processing", $page_count: pages, $chunk_count: 0, $uploaded_by: uploadedBy,
  });

  try {
    const vectors = await embed(chunks.map((c) => c.content), "RETRIEVAL_DOCUMENT");
    if (vectors.length !== chunks.length) throw new Error(`Embedding count mismatch (${vectors.length}/${chunks.length})`);

    const tx = db.transaction((rows) => {
      rows.forEach(({ chunk, vector }) => {
        q.insertChunk.run({
          $document_id: id,
          $chunk_index: chunk.index,
          $content: chunk.content,
          $embedding: encodeVector(vector),
          $meta: JSON.stringify({ page: chunk.page, heading: chunk.heading, char_count: chunk.content.length }),
        });
      });
    });
    tx(chunks.map((chunk, i) => ({ chunk, vector: vectors[i] })));

    q.setDocumentStatus.run({
      $id: id, $status: "ready", $error: null,
      $page_count: pages, $chunk_count: chunks.length,
    });
    return { document_id: id, filename, pages, chunks: chunks.length, status: "ready" };
  } catch (err) {
    q.setDocumentStatus.run({
      $id: id, $status: "failed", $error: String(err.message || err).slice(0, 500),
      $page_count: pages, $chunk_count: 0,
    });
    throw err;
  }
}

if (import.meta.main) {
  const args = process.argv.slice(2);
  const flag = (name) => {
    const i = args.indexOf(`--${name}`);
    return i >= 0 ? args[i + 1] : null;
  };
  const positional = args.filter((a, i) => !a.startsWith("--") && !args[i - 1]?.startsWith("--"));
  const source = positional[0] || resolve(import.meta.dir, "../corpus/afh-dossier.txt");
  const label = flag("label") || "Ali Fatima Hospital — Intelligence Dossier (Nov 2026)";

  if (!existsSync(source)) {
    console.error(`✖ Source not found: ${source}`);
    process.exit(1);
  }
  console.log(`→ Ingesting ${source}`);
  const result = await ingest({ path: source, label, replace: true, docId: "afh-dossier" });
  console.log(`✔ Ready: ${result.chunks} chunks from ${result.pages} pages → document ${result.document_id}`);
  console.log(`  Store now holds ${q.countChunks()} chunks across ${q.countDocs()} document(s).`);
}
