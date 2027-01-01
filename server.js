/**
 * Ali Fatima Hospital — Bun server.
 * Serves the static site, the Fatima Care AI streaming API (RAG + judge),
 * lead/appointment capture and the admin dashboard API.
 *
 * API surface mirrors ai_lead_system (FastAPI):
 *   POST /api/chat            → SSE stream  (plus non-stream JSON with ?stream=0)
 *   GET  /api/job-status      → legacy polling contract
 *   POST /api/lead            → contact / appointment capture
 *   POST /api/admin/login     → bearer token
 *   GET  /api/admin/{documents,leads,messages,stats,eval}
 *   POST /api/admin/upload-pdf, /api/admin/reindex
 *   DEL  /api/admin/documents/:id
 */
import { existsSync, mkdirSync, statSync } from "node:fs";
import { readFile, writeFile, unlink } from "node:fs/promises";
import { extname, join, normalize, resolve } from "node:path";
import { q, saveLead, db } from "./lib/db.js";
import { hashPassword, signToken, verifyPassword, verifyToken } from "./lib/auth.js";
import { runChat, prepare, streamAnswer } from "./lib/rag.js";
import { MODEL, FALLBACK_MODELS, modelStatus } from "./lib/gemini.js";
import { ingest } from "./scripts/ingest.mjs";

const ROOT = import.meta.dir;
const PUBLIC = join(ROOT, "public");
const UPLOADS = join(ROOT, "data", "uploads");
const PORT = Number(process.env.AFH_PORT || 4500); // ignore ambient PORT from the host shell
mkdirSync(UPLOADS, { recursive: true });

/* ---------------- default admin ---------------- */
if (!q.getAdmin.get(process.env.ADMIN_USERNAME || "admin")) {
  q.createAdmin.run(
    process.env.ADMIN_USERNAME || "admin",
    await hashPassword(process.env.ADMIN_PASSWORD || "admin123")
  );
}

/* ---------------- helpers ---------------- */
const MIME = {
  ".html": "text/html; charset=utf-8",
  ".css": "text/css; charset=utf-8",
  ".js": "text/javascript; charset=utf-8",
  ".mjs": "text/javascript; charset=utf-8",
  ".json": "application/json; charset=utf-8",
  ".webp": "image/webp",
  ".jpg": "image/jpeg",
  ".jpeg": "image/jpeg",
  ".png": "image/png",
  ".svg": "image/svg+xml",
  ".ico": "image/x-icon",
  ".woff2": "font/woff2",
  ".txt": "text/plain; charset=utf-8",
  ".pdf": "application/pdf",
  ".webmanifest": "application/manifest+json",
};

const json = (data, status = 200) =>
  new Response(JSON.stringify(data), {
    status,
    headers: { "Content-Type": "application/json; charset=utf-8", "Cache-Control": "no-store" },
  });

const sleep = (ms) => new Promise((r) => setTimeout(r, ms));

/* ---------------- rate limiting (per IP) ---------------- */
const buckets = new Map();
function rateLimit(ip, key, max, windowMs) {
  const id = `${ip}:${key}`;
  const now = Date.now();
  const hits = (buckets.get(id) || []).filter((t) => now - t < windowMs);
  if (hits.length >= max) return false;
  hits.push(now);
  buckets.set(id, hits);
  if (buckets.size > 5000) buckets.clear();
  return true;
}
setInterval(() => { if (buckets.size > 2000) buckets.clear(); }, 600_000).unref?.();

function authed(req) {
  const header = req.headers.get("authorization") || "";
  const token = header.startsWith("Bearer ") ? header.slice(7) : "";
  return verifyToken(token);
}

/* ---------------- static ---------------- */
async function serveStatic(pathname) {
  let rel = decodeURIComponent(pathname);
  if (rel.endsWith("/")) rel += "index.html";
  const target = normalize(join(PUBLIC, rel));
  if (!target.startsWith(PUBLIC)) return new Response("Forbidden", { status: 403 });

  let file = target;
  if (!existsSync(file) && existsSync(`${target}.html`)) file = `${target}.html`;
  if (!existsSync(file) || statSync(file).isDirectory()) {
    file = join(PUBLIC, "404.html");
    if (!existsSync(file)) return new Response("Not found", { status: 404 });
    return new Response(await readFile(file), {
      status: 404,
      headers: { "Content-Type": "text/html; charset=utf-8" },
    });
  }
  const ext = extname(file).toLowerCase();
  const immutable = /\.(webp|jpg|jpeg|png|woff2)$/.test(ext);
  return new Response(await readFile(file), {
    headers: {
      "Content-Type": MIME[ext] || "application/octet-stream",
      "Cache-Control": immutable ? "public, max-age=604800" : "public, max-age=0, must-revalidate",
      "X-Content-Type-Options": "nosniff",
    },
  });
}

/* ---------------- chat ---------------- */
async function handleChat(req, ip) {
  if (!rateLimit(ip, "chat", 10, 60_000)) {
    return json({ detail: "Too many messages — please wait a minute." }, 429);
  }
  let payload;
  try { payload = await req.json(); } catch { return json({ detail: "Invalid JSON body" }, 400); }
  const query = String(payload?.query || "").trim().slice(0, 1200);
  const sessionId = String(payload?.session_id || "anon").slice(0, 64);
  if (!query) return json({ detail: "A question is required" }, 400);

  const wantsStream = new URL(req.url).searchParams.get("stream") !== "0";

  if (!wantsStream) {
    try {
      const result = await runChat(query, sessionId);
      return json({ status: "completed", result });
    } catch (err) {
      return json({ status: "failed", message: "The AI assistant is unavailable right now. Please call 042-35459806." }, 503);
    }
  }

  // Legacy polling contract compatibility: each stream is its own job id.
  const jobId = crypto.randomUUID();

  const stream = new ReadableStream({
    async start(controller) {
      const enc = new TextEncoder();
      const send = (event, data) => {
        controller.enqueue(enc.encode(`event: ${event}\ndata: ${JSON.stringify(data)}\n\n`));
      };
      send("meta", { job_id: jobId, model: MODEL, chain: modelStatus() });
      try {
        const prepared = await prepare(query, sessionId);
        send("sources", prepared.chunks.map((c) => ({
          title: c.heading || c.filename, page: c.page, file: c.filename,
          score: Math.round((c.rerank_score ?? c.score ?? 0) * 100) / 100,
        })));
        const gen = streamAnswer({ ...prepared, query, sessionId });
        let step = await gen.next();
        while (!step.done) {
          const evt = step.value;
          if (evt.type === "token") send("token", { t: evt.value });
          else if (evt.type === "done") send("done", evt.payload);
          else if (evt.type === "judge") send("judge", evt.verdict);
          step = await gen.next();
        }
      } catch (err) {
        console.error("[chat]", err?.message || err);
        send("error", {
          message:
            "I could not reach the knowledge base just now. Please call 042-35459806 or use the contact form, and our team will help you directly.",
        });
      } finally {
        controller.close();
      }
    },
  });

  return new Response(stream, {
    headers: {
      "Content-Type": "text/event-stream; charset=utf-8",
      "Cache-Control": "no-cache, no-transform",
      Connection: "keep-alive",
      "X-Accel-Buffering": "no",
    },
  });
}

/* ---------------- leads ---------------- */
async function handleLead(req, ip) {
  if (!rateLimit(ip, "lead", 5, 3_600_000)) {
    return json({ detail: "Too many submissions. Please call us instead." }, 429);
  }
  let payload;
  try { payload = await req.json(); } catch { return json({ detail: "Invalid JSON body" }, 400); }
  const name = String(payload?.name || "").trim();
  const phone = String(payload?.phone || "").trim();
  const email = String(payload?.email || "").trim();
  if (name.length < 2) return json({ detail: "Please share your name." }, 400);
  if (!phone && !email) return json({ detail: "Please add a phone number or email so we can reach you." }, 400);

  saveLead({
    name, phone, email,
    company: String(payload?.department || payload?.company || "").slice(0, 120),
    message: String(payload?.message || "").slice(0, 2000),
    source: String(payload?.source || "form").slice(0, 16),
    session_id: String(payload?.session_id || "").slice(0, 64),
  });
  return json({ status: "ok", message: "Received — our team will contact you shortly." }, 201);
}

/* ---------------- admin ---------------- */
async function handleAdmin(req, url, ip) {
  const path = url.pathname;

  if (path === "/api/admin/login" && req.method === "POST") {
    if (!rateLimit(ip, "login", 5, 60_000)) return json({ detail: "Too many attempts" }, 429);
    let payload;
    try { payload = await req.json(); } catch { return json({ detail: "Invalid JSON" }, 400); }
    const user = q.getAdmin.get(String(payload?.username || ""));
    if (!user || !(await verifyPassword(String(payload?.password || ""), user.password_hash))) {
      return json({ detail: "Invalid credentials" }, 401);
    }
    return json({ access_token: signToken(user.username), token_type: "bearer" });
  }

  if (!authed(req)) return json({ detail: "Unauthorized" }, 401);

  if (path === "/api/admin/stats") {
    const avg = q.avgJudge();
    return json({
      documents: q.countDocs(),
      chunks: q.countChunks(),
      leads: q.countLeads().n,
      messages: q.countMessages().n,
      avg_judge: avg?.avg ? Math.round(avg.avg * 10) / 10 : null,
      model: process.env.GEMINI_MODEL || "gemini-2.5-flash",
      embed_model: process.env.GEMINI_EMBED_MODEL || "gemini-embedding-001",
    });
  }

  if (path === "/api/admin/documents" && req.method === "GET") return json(q.listDocuments.all());
  if (path === "/api/admin/leads" && req.method === "GET") return json(q.listLeads.all());
  if (path === "/api/admin/messages" && req.method === "GET") return json(q.listMessages.all());

  if (path === "/api/admin/eval" && req.method === "GET") {
    const file = join(ROOT, "data", "eval-latest.json");
    if (!existsSync(file)) return json({ available: false });
    try { return json({ available: true, ...JSON.parse(await readFile(file, "utf8")) }); }
    catch { return json({ available: false }); }
  }

  if (path === "/api/admin/upload-pdf" && req.method === "POST") {
    if (!rateLimit(ip, "upload", 6, 3_600_000)) return json({ detail: "Upload limit reached" }, 429);
    const form = await req.formData();
    const file = form.get("file");
    if (!file || typeof file === "string") return json({ detail: "No file uploaded" }, 400);
    const buf = new Uint8Array(await file.arrayBuffer());
    if (!(buf[0] === 0x25 && buf[1] === 0x50 && buf[2] === 0x44 && buf[3] === 0x46)) {
      return json({ detail: "Only PDF files are accepted" }, 400);
    }
    if (buf.byteLength > 20 * 1024 * 1024) return json({ detail: "File too large (max 20 MB)" }, 413);
    const id = crypto.randomUUID();
    const stored = join(UPLOADS, `${id}.pdf`);
    await writeFile(stored, buf);
    // Ingest in the background; the dashboard polls document status.
    ingest({ path: stored, label: file.name || "document.pdf", storedPath: stored, uploadedBy: "admin", docId: id })
      .catch((err) => console.error("[upload]", err?.message || err));
    return json({ document_id: id, filename: file.name, status: "queued" }, 202);
  }

  if (path === "/api/admin/reindex" && req.method === "POST") {
    const source = join(ROOT, "corpus", "afh-dossier.txt");
    ingest({ path: source, label: "Ali Fatima Hospital — Intelligence Dossier (Nov 2026)", replace: true, docId: "afh-dossier" })
      .then((r) => console.log("[reindex]", r))
      .catch((err) => console.error("[reindex]", err?.message || err));
    return json({ status: "queued" }, 202);
  }

  const del = path.match(/^\/api\/admin\/documents\/([\w-]+)$/);
  if (del && req.method === "DELETE") {
    q.deleteDocument.run(del[1]);
    return json({ status: "deleted" });
  }

  return json({ detail: "Not found" }, 404);
}

/* ---------------- router ---------------- */
const server = Bun.serve({
  port: PORT,
  hostname: process.env.HOST || "127.0.0.1",
  idleTimeout: 120,
  async fetch(req) {
    const url = new URL(req.url);
    const ip = req.headers.get("x-forwarded-for")?.split(",")[0].trim() || "local";

    if (req.method === "OPTIONS") {
      return new Response(null, { status: 204, headers: { "Access-Control-Allow-Origin": "*" } });
    }

    try {
      if (url.pathname === "/api/health") {
        return json({
          status: "ok",
          chunks: q.countChunks(),
          documents: q.countDocs(),
          model: MODEL,
          fallbacks: FALLBACK_MODELS,
          model_status: modelStatus(),
        });
      }
      if (url.pathname === "/api/chat" && req.method === "POST") return await handleChat(req, ip);
      if (url.pathname === "/api/job-status") {
        // Legacy polling contract kept for API compatibility (streaming is primary).
        return json({ status: "not_found" });
      }
      if (url.pathname === "/api/lead" && req.method === "POST") return await handleLead(req, ip);
      if (url.pathname.startsWith("/api/admin")) return await handleAdmin(req, url, ip);
      if (url.pathname.startsWith("/api/")) return json({ detail: "Not found" }, 404);
      return await serveStatic(url.pathname);
    } catch (err) {
      console.error("[server]", err?.stack || err);
      return json({ detail: "Server error" }, 500);
    }
  },
});

console.log(`\n  Ali Fatima Hospital → http://127.0.0.1:${server.port}`);
console.log(`  Knowledge base: ${q.countChunks()} chunks / ${q.countDocs()} documents\n`);
