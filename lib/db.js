import { Database } from "bun:sqlite";
import { mkdirSync } from "node:fs";
import { dirname, resolve } from "node:path";

const DB_PATH = resolve(import.meta.dir, "../data/afh.db");
mkdirSync(dirname(DB_PATH), { recursive: true });

export const db = new Database(DB_PATH, { create: true });
db.exec("PRAGMA journal_mode = WAL;");
db.exec("PRAGMA foreign_keys = ON;");

db.exec(`
CREATE TABLE IF NOT EXISTS admin_users (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  username TEXT UNIQUE NOT NULL,
  password_hash TEXT NOT NULL,
  created_at TEXT DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS documents (
  id TEXT PRIMARY KEY,
  filename TEXT NOT NULL,
  stored_path TEXT,
  status TEXT NOT NULL DEFAULT 'queued',
  error TEXT,
  page_count INTEGER,
  chunk_count INTEGER,
  uploaded_by TEXT,
  created_at TEXT DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS chunks (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  document_id TEXT NOT NULL REFERENCES documents(id) ON DELETE CASCADE,
  chunk_index INTEGER NOT NULL,
  content TEXT NOT NULL,
  embedding BLOB,
  meta TEXT,
  UNIQUE(document_id, chunk_index)
);
CREATE INDEX IF NOT EXISTS idx_chunks_doc ON chunks(document_id);

CREATE TABLE IF NOT EXISTS leads (
  id TEXT PRIMARY KEY,
  name TEXT,
  email TEXT,
  phone TEXT,
  company TEXT,
  message TEXT,
  source TEXT NOT NULL DEFAULT 'form',
  session_id TEXT,
  status TEXT NOT NULL DEFAULT 'new',
  created_at TEXT DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS chat_messages (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  session_id TEXT NOT NULL,
  role TEXT NOT NULL,
  content TEXT NOT NULL,
  judge_score REAL,
  judge_feedback TEXT,
  latency_ms INTEGER,
  created_at TEXT DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX IF NOT EXISTS idx_chat_session ON chat_messages(session_id);
`);

/* ---------------- embeddings as BLOB ---------------- */

export function encodeVector(vec) {
  const f32 = new Float32Array(vec);
  return new Uint8Array(f32.buffer);
}

export function decodeVector(blob) {
  if (!blob) return null;
  const u8 = blob instanceof Uint8Array ? blob : new Uint8Array(blob);
  return new Float32Array(u8.buffer, u8.byteOffset, u8.byteLength / 4);
}

export function cosine(a, b) {
  let dot = 0, na = 0, nb = 0;
  const n = Math.min(a.length, b.length);
  for (let i = 0; i < n; i++) {
    dot += a[i] * b[i];
    na += a[i] * a[i];
    nb += b[i] * b[i];
  }
  if (!na || !nb) return 0;
  return dot / (Math.sqrt(na) * Math.sqrt(nb));
}

/* ---------------- queries ---------------- */

export const q = {
  allChunks: () => db.query(
    `SELECT c.id, c.document_id, c.chunk_index, c.content, c.embedding, c.meta, d.filename
     FROM chunks c JOIN documents d ON d.id = c.document_id`
  ).all(),

  countChunks: () => db.query("SELECT COUNT(*) AS n FROM chunks").get().n,
  countDocs: () => db.query("SELECT COUNT(*) AS n FROM documents").get().n,

  insertDocument: db.query(
    `INSERT INTO documents (id, filename, stored_path, status, page_count, chunk_count, uploaded_by)
     VALUES ($id, $filename, $stored_path, $status, $page_count, $chunk_count, $uploaded_by)`
  ),

  setDocumentStatus: db.query(
    "UPDATE documents SET status = $status, error = $error, page_count = $page_count, chunk_count = $chunk_count WHERE id = $id"
  ),

  insertChunk: db.query(
    `INSERT OR REPLACE INTO chunks (document_id, chunk_index, content, embedding, meta)
     VALUES ($document_id, $chunk_index, $content, $embedding, $meta)`
  ),

  deleteDocument: db.query("DELETE FROM documents WHERE id = ?"),
  listDocuments: db.query("SELECT * FROM documents ORDER BY created_at DESC"),

  insertLead: db.query(
    `INSERT INTO leads (id, name, email, phone, company, message, source, session_id)
     VALUES ($id, $name, $email, $phone, $company, $message, $source, $session_id)`
  ),
  listLeads: db.query("SELECT * FROM leads ORDER BY created_at DESC LIMIT 300"),
  countLeads: () => db.query("SELECT COUNT(*) AS n FROM leads").get(),

  insertMessage: db.query(
    `INSERT INTO chat_messages (session_id, role, content, judge_score, judge_feedback, latency_ms)
     VALUES ($session_id, $role, $content, $judge_score, $judge_feedback, $latency_ms)`
  ),
  history: db.query(
    "SELECT role, content FROM chat_messages WHERE session_id = ? ORDER BY id DESC LIMIT ?"
  ),
  setJudge: db.query("UPDATE chat_messages SET judge_score = $judge_score, judge_feedback = $judge_feedback WHERE id = $id"),
  listMessages: db.query("SELECT * FROM chat_messages ORDER BY id DESC LIMIT 200"),
  countMessages: () => db.query("SELECT COUNT(*) AS n FROM chat_messages").get(),
  avgJudge: () => db.query("SELECT AVG(judge_score) AS avg FROM chat_messages WHERE judge_score IS NOT NULL").get(),

  getAdmin: db.query("SELECT * FROM admin_users WHERE username = ?"),
  createAdmin: db.query("INSERT INTO admin_users (username, password_hash) VALUES (?, ?)"),
};

export function saveLead(lead) {
  q.insertLead.run({
    $id: crypto.randomUUID(),
    $name: (lead.name || "Website visitor").slice(0, 120),
    $email: (lead.email || "").slice(0, 160) || null,
    $phone: (lead.phone || "").slice(0, 40) || null,
    $company: (lead.company || "").slice(0, 120) || null,
    $message: (lead.message || "").slice(0, 2000) || null,
    $source: (lead.source || "form").slice(0, 16),
    $session_id: (lead.session_id || "").slice(0, 64) || null,
  });
}
