/**
 * RAG pipeline — port of ai_lead_system/backend/services/rag_pipeline.py
 *   embed query → vector search (top 20) → Gemini rerank → top 5
 *   → grounded generation (streamed) → LLM judge → optional retry
 *   → <contact_intent> lead capture
 */
import { db, q, cosine, decodeVector, saveLead } from "./db.js";
import { embed, generate, generateJSON, generateStream, lastUsedModel } from "./gemini.js";

const TOP_K_RETRIEVE = Number(process.env.TOP_K_RETRIEVE || 20);
const TOP_K_FINAL = Number(process.env.TOP_K_FINAL || 5);
const HISTORY_TURNS = Number(process.env.HISTORY_TURNS || 6);
const JUDGE_ENABLED = (process.env.JUDGE_ENABLED ?? "true") !== "false";
const JUDGE_STRICT = (process.env.JUDGE_STRICT ?? "false") === "true";
const JUDGE_THRESHOLD = Number(process.env.JUDGE_THRESHOLD || 6);

export const SYSTEM_PROMPT = `You are "Fatima Care AI", the official assistant of Ali Fatima Hospital (AFH), Lahore — a 650-bed tertiary-care teaching hospital on Bhobtian Avenue, 9 km Raiwind Road, run by the Madinah Foundation.

RULES
1. Ground every factual claim in the CONTEXT. If the context does not contain the answer, say so plainly and offer the hospital phone numbers (042-35459806 / +92 42 35459805) or the contact page. Never invent doctors, prices, timings, bed counts or policies.
2. You are not a doctor. Never diagnose, prescribe, or give a treatment plan. For any urgent symptom (chest pain, breathing difficulty, stroke signs, severe bleeding, labour, high fever in an infant) tell the user to come to the Emergency Department immediately or call 1122 — it is open 24/7.
3. When the context contains conflicting figures (for example bed capacity is published as 650, 600 and 500 on different official pages), state the hospital's own current figure first and note the variation honestly.
4. LANGUAGE: always reply in the same language and script as the user's latest message. If they write Roman Urdu (Urdu in English letters, e.g. "aap ka OPD kab khulta hai?"), answer in natural, simple Roman Urdu — not English and not Urdu script. If they write Urdu script, answer in Urdu script. If they write English, answer in English. Keep names, numbers, phone numbers, emails and medical terms exactly as in the context. The CONTEXT is in English: translate the facts, never refuse because of language.
5. Warm, plain, respectful tone. Short paragraphs, markdown formatting, **bold** for key facts, bullet lists for options. Keep answers under 160 words unless the user asks for detail. Do not print passage numbers like [1] or source tags like [S4] — the interface shows sources separately.
6. If the user asks about appointments, OPD timings, reports, billing or visiting, give the concrete next step and the exact phone number.

LEAD CAPTURE: if the user asks to be contacted, wants a call back, or shares their name/phone/email, append at the very end of your reply exactly one block on its own line:
<contact_intent>{"name": "...", "phone": "...", "email": "...", "note": "..."}</contact_intent>`;

const CONTACT_RE = /<contact_intent>\s*(\{[\s\S]*?\})\s*<\/contact_intent>/;

export function stripContactIntent(text) {
  const m = text.match(CONTACT_RE);
  if (!m) return { text: text.trim(), contact: null };
  const clean = text.replace(CONTACT_RE, "").trim();
  try {
    const raw = JSON.parse(m[1]);
    const contact = {};
    for (const [k, v] of Object.entries(raw)) {
      if (v != null && String(v).trim()) contact[k] = String(v).trim();
    }
    return { text: clean, contact };
  } catch {
    return { text: clean, contact: null };
  }
}

/** Vector search across every ingested chunk (cosine, in-process). */
export function vectorSearch(queryVector, topK = TOP_K_RETRIEVE) {
  const rows = q.allChunks();
  const scored = [];
  for (const row of rows) {
    const vec = decodeVector(row.embedding);
    if (!vec) continue;
    const score = cosine(queryVector, vec);
    let meta = {};
    try { meta = JSON.parse(row.meta || "{}"); } catch { /* noop */ }
    scored.push({
      chunk_id: row.id,
      document_id: row.document_id,
      filename: row.filename,
      chunk_index: row.chunk_index,
      content: row.content,
      page: meta.page ?? null,
      heading: meta.heading ?? null,
      score,
    });
  }
  scored.sort((a, b) => b.score - a.score);
  return scored.slice(0, topK);
}

/** Lexical fallback when embeddings are unavailable (no API needed). */
const STOP = new Set(
  "the and for are was were you your what when where how why does did with from have has had this that these those can could about our ours was will would should they their them there then than into over under all any but not his her its it is at by be or if do we us i a an of on in to as".split(" ")
);

export function keywordSearch(query, topK = TOP_K_RETRIEVE) {
  const terms = (String(query).toLowerCase().match(/[a-z0-9]{3,}/g) || []).filter((t) => !STOP.has(t));
  const rows = q.allChunks();
  if (!terms.length) return [];
  const scored = [];
  for (const row of rows) {
    const low = String(row.content || "").toLowerCase();
    let score = 0;
    for (const t of terms) {
      const hits = low.split(t).length - 1;
      if (hits > 0) score += (1 + Math.log(hits)) * (1 + t.length / 8);
    }
    if (!score) continue;
    let meta = {};
    try { meta = JSON.parse(row.meta || "{}"); } catch { /* noop */ }
    scored.push({
      chunk_id: row.id,
      document_id: row.document_id,
      filename: row.filename,
      chunk_index: row.chunk_index,
      content: row.content,
      page: meta.page ?? null,
      heading: meta.heading ?? null,
      score: score / 10,
    });
  }
  scored.sort((a, b) => b.score - a.score);
  return scored.slice(0, topK);
}

/** LLM reranker — port of services/reranker.py */
export async function rerank(query, chunks) {
  if (chunks.length <= TOP_K_FINAL) return chunks.slice(0, TOP_K_FINAL);
  try {
    return await llmRerank(query, chunks);
  } catch (err) {
    // Reranking is an optimisation; vector order is still a decent answer.
    console.warn("[rag] rerank failed, keeping retrieval order:", String(err?.message || err).slice(0, 120));
    return chunks.slice(0, TOP_K_FINAL);
  }
}

async function llmRerank(query, chunks) {
  const numbered = chunks.map((c, i) => `[${i}] ${c.content.slice(0, 1000)}`).join("\n\n");
  const data = await generateJSON(
    `You are a relevance-scoring engine for a hospital knowledge base. Given a QUERY and numbered PASSAGES, score how well each passage helps answer the query.

QUERY: ${query}

PASSAGES:
${numbered}

Respond ONLY as JSON: {"rankings": [{"index": 0, "score": 8}, ...]} covering every passage index with a score 0-10.`,
    { system: "You output valid JSON only. No prose.", maxTokens: 1200 }
  );
  const scored = [];
  if (data?.rankings) {
    for (const r of data.rankings) {
      const i = Number(r.index);
      if (Number.isInteger(i) && chunks[i]) {
        scored.push({ ...chunks[i], rerank_score: Number(r.score) || 0 });
      }
    }
  }
  if (!scored.length) return chunks.slice(0, TOP_K_FINAL);
  scored.sort((a, b) => (b.rerank_score ?? 0) - (a.rerank_score ?? 0));
  return scored.slice(0, TOP_K_FINAL);
}

/** LLM judge — port of services/judge.py */
export async function judgeAnswer(query, context, answer) {
  const data = await generateJSON(
    `QUERY:
${query}

CONTEXT GIVEN TO THE ASSISTANT:
${context.slice(0, 5000)}

ASSISTANT ANSWER:
${answer}

Score the ANSWER: groundedness (every claim supported by CONTEXT), relevance (answers the QUERY), clarity (readable and actionable). Each 0-10.
Respond ONLY as JSON: {"groundedness": 0, "relevance": 0, "clarity": 0, "overall": 0, "explanation": "one short sentence"}`,
    { system: "You are an impartial evaluator of hospital assistant answers. Be strict about invented facts and unsafe medical advice.", maxTokens: 500 }
  );
  if (!data) return null;
  const num = (v) => (Number.isFinite(Number(v)) ? Number(v) : 0);
  return {
    groundedness: num(data.groundedness),
    relevance: num(data.relevance),
    clarity: num(data.clarity),
    overall: num(data.overall) || (num(data.groundedness) + num(data.relevance) + num(data.clarity)) / 3,
    explanation: String(data.explanation || "").slice(0, 500),
  };
}

export function historyText(sessionId) {
  const rows = q.history.all(sessionId, HISTORY_TURNS).reverse();
  return rows
    .map((m) => `${m.role === "user" ? "User" : "Assistant"}: ${m.content.slice(0, 600)}`)
    .join("\n");
}

/** Canonical, always-true facts from the dossier's contact chapter (Ch. 9).
 *  Keeping them in context stops the model inventing phone numbers. */
const CANONICAL_FACTS = `HOSPITAL FACTS — canonical, always current:
- Name: Ali Fatima Hospital (AFH), also "Ali Fatima Teaching Hospital"
- Address: Bhobtian Avenue, 9 km Raiwind Road, Bhobtian Chowk, Lahore, Punjab, Pakistan
- Telephone: 042-35459806 (website) · +92 42 35459805 (listing & HR)
- Email: info@afh.org.pk
- Hours: open 24 hours, Monday to Sunday, all day
- Emergency: walk in at any hour, or call 1122
- Beds: AFH publishes 650; other official pages say 600 and 500
- Parent: Madinah Foundation (charitable, non-profit)
- Teaching: attached hospital of Abu Umara Medical & Dental College (AUMDC), a constituent college of Green International University`;

export function buildContext(chunks) {
  const body = chunks
    .map((c, i) => `[${i + 1}] ${c.heading || c.filename} · p.${c.page ?? "?"} · chunk ${c.chunk_index}\n${c.content}`)
    .join("\n\n---\n\n");
  return `${CANONICAL_FACTS}\n\n---\n\n${body}`;
}

export function buildPrompt({ context, history, query }) {
  return `CONTEXT FROM OUR DOCUMENTS:
${context || "(no internal documents matched this question)"}

CONVERSATION SO FAR:
${history || "(new conversation)"}

USER'S LATEST QUESTION:
${query}

Write your reply now. Detect the language of the USER'S LATEST QUESTION above and answer in exactly that language and script: English question → English answer; Roman Urdu question → Roman Urdu answer; Urdu-script question → Urdu answer. Do not mix languages and ignore the language of the CONTEXT.`;
}

export function sourcesOf(chunks) {
  return chunks.map((c) => ({
    title: c.heading || c.filename,
    page: c.page,
    file: c.filename,
    score: Math.round((c.rerank_score ?? c.score ?? 0) * 100) / 100,
  }));
}

/**
 * Full pipeline. Returns { chunks, context } before generation so the caller
 * can stream tokens.
 */
export async function prepare(query, sessionId) {
  const history = historyText(sessionId);
  q.insertMessage.run({
    $session_id: sessionId, $role: "user", $content: query.slice(0, 4000),
    $judge_score: null, $judge_feedback: null, $latency_ms: null,
  });
  let queryVec = null;
  let retrieval = "vector";
  try {
    [queryVec] = await embed([query], "RETRIEVAL_QUERY");
  } catch (err) {
    // Embedding quota is separate from generation, but it can fail too.
    retrieval = "keyword";
    console.warn("[rag] embeddings unavailable, using keyword retrieval:", String(err?.message || err).slice(0, 120));
  }
  const candidates = queryVec ? vectorSearch(queryVec, TOP_K_RETRIEVE) : keywordSearch(query, TOP_K_RETRIEVE);
  const chunks = candidates.length ? await rerank(query, candidates) : [];
  const context = buildContext(chunks);
  return { history, chunks, context, retrieval, prompt: buildPrompt({ context, history, query }) };
}

/** Last-resort answer built straight from retrieved text — no model needed. */
export function extractiveAnswer(query, chunks) {
  const terms = (String(query).toLowerCase().match(/[a-z0-9]{3,}/g) || []).filter((t) => !STOP.has(t));
  const phone = "042-35459806";
  const scored = [];

  for (const c of chunks.slice(0, 5)) {
    for (const raw of String(c.content || "").split(/(?<=[.!?])\s+/)) {
      const sentence = raw.replace(/\s+/g, " ").trim();
      if (sentence.length < 45 || sentence.length > 320) continue;
      const low = sentence.toLowerCase();
      let score = 0;
      for (const t of terms) if (low.includes(t)) score += 1 + t.length / 8;
      if (score > 0) scored.push({ sentence, score, page: c.page });
    }
  }

  scored.sort((a, b) => b.score - a.score);
  const picked = [];
  const seen = new Set();
  for (const item of scored) {
    const key = item.sentence.slice(0, 50).toLowerCase();
    if (seen.has(key)) continue;
    seen.add(key);
    picked.push(item);
    if (picked.length === 3) break;
  }

  if (!picked.length) {
    return `I could not reach my language model just now, and I would rather not guess.\n\nPlease call **${phone}** — the emergency line answers 24/7 — or use the [contact page](contact.html) and our team will help you directly.`;
  }

  const lines = picked.map((p) => `- ${p.sentence}${p.page ? ` _(p. ${p.page})_` : ""}`).join("\n");
  return `**From the hospital's own records** — the AI model is unavailable right now, so here is the relevant text verbatim:\n\n${lines}\n\nFor anything urgent, call **${phone}** or come to the Emergency Department, open 24 hours a day.`;
}

/** Streams deltas and returns the final record. */
export async function* streamAnswer({ prompt, query, chunks, context, sessionId }) {
  const started = Date.now();
  let full = "";
  let degraded = false;
  let degradeReason = null;

  try {
    for await (const delta of generateStream(prompt, {
      system: SYSTEM_PROMPT, temperature: 0.3, maxTokens: 900,
    })) {
      full += delta;
      yield { type: "token", value: delta };
    }
  } catch (err) {
    // Every model is cooling down or the request failed — answer from the
    // retrieved passages instead of ending the conversation with an error.
    degraded = true;
    degradeReason = err?.code === "NO_MODEL" ? "no_model" : "generation_failed";
    console.warn("[rag] generation unavailable, using extractive answer:", String(err?.message || err).slice(0, 160));
    full = extractiveAnswer(query, chunks);
    for (const piece of full.match(/\S+\s*/g) || [full]) yield { type: "token", value: piece };
  }

  let { text, contact } = stripContactIntent(full);

  if (contact && (contact.name || contact.phone || contact.email)) {
    try {
      saveLead({
        name: contact.name || "Chat visitor",
        email: contact.email, phone: contact.phone,
        message: contact.note || query, source: "chat", session_id: sessionId,
      });
    } catch { /* lead capture must never break the reply */ }
  }

  const inserted = q.insertMessage.run({
    $session_id: sessionId, $role: "assistant", $content: text.slice(0, 8000),
    $judge_score: null, $judge_feedback: null,
    $latency_ms: Date.now() - started,
  });

  const result = {
    message: text,
    judge: null,
    sources: sourcesOf(chunks),
    contexts: chunks.map((c) => c.content),
    degraded,
    degrade_reason: degradeReason,
    model: lastUsedModel(),
  };

  // Deliver the answer first; the judge is a QA loop, not UX latency.
  yield { type: "done", payload: { ...result } };

  if (JUDGE_ENABLED && !degraded) {
    try {
      const verdict = await judgeAnswer(query, context, text);
      if (verdict) {
        result.judge = verdict;
        q.setJudge.run({
          $id: inserted.lastInsertRowid, $judge_score: verdict.overall,
          $judge_feedback: JSON.stringify(verdict),
        });
        yield { type: "judge", verdict };
      }
    } catch { /* judge is optional */ }
  }

  return result;
}

export async function runChat(query, sessionId) {
  const prepared = await prepare(query, sessionId);
  const gen = streamAnswer({ ...prepared, query, sessionId });
  let step = await gen.next();
  while (!step.done) step = await gen.next();
  return step.value;
}
