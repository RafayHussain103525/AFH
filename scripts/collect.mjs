/**
 * Step 1 of evaluation: run the golden questions through the live RAG pipeline
 * and write {question, answer, contexts, reference} to data/eval-dataset.json.
 * Step 2 is eval/ragas_eval.py, which scores that file with RAGAS.
 *
 *   bun run eval:collect      →  python eval/ragas_eval.py
 */
import { writeFileSync, mkdirSync } from "node:fs";
import { resolve } from "node:path";
import { runChat } from "../lib/rag.js";
import { GOLDEN } from "./golden-set.mjs";

const limit = Number(process.argv[2] || GOLDEN.length);
const rows = [];
const started = Date.now();

for (const item of GOLDEN.slice(0, limit)) {
  process.stdout.write(`→ ${item.id} … `);
  try {
    const result = await runChat(item.question, `eval-${item.id}-${Date.now()}`);
    rows.push({
      id: item.id,
      question: item.question,
      reference: item.reference,
      answer: result.message,
      contexts: result.contexts || [],
      judge: result.judge?.overall ?? null,
      source: item.source,
    });
    process.stdout.write(`ok (judge ${result.judge?.overall ?? "—"})\n`);
  } catch (err) {
    rows.push({
      id: item.id, question: item.question, reference: item.reference,
      answer: "", contexts: [], judge: null, source: item.source,
      error: String(err?.message || err),
    });
    process.stdout.write(`FAILED: ${err?.message || err}\n`);
  }
  await new Promise((r) => setTimeout(r, 2500));
}

const out = resolve(import.meta.dir, "../data/eval-dataset.json");
mkdirSync(resolve(import.meta.dir, "../data"), { recursive: true });
writeFileSync(out, JSON.stringify({ model: process.env.GEMINI_MODEL, rows }, null, 2));

const scored = rows.filter((r) => r.answer);
console.log(`\n✓ ${scored.length}/${rows.length} answers collected in ${Math.round((Date.now() - started) / 1000)}s`);
console.log(`  → ${out}`);
if (scored.length) {
  const avg = scored.reduce((a, r) => a + (r.judge || 0), 0) / scored.filter((r) => r.judge).length;
  console.log(`  Average LLM-judge score: ${avg.toFixed(1)}/10`);
}
