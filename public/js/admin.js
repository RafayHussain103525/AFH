/* Fatima Care AI — admin console (vanilla JS) */
(function () {
  "use strict";

  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => Array.from(r.querySelectorAll(s));
  const TOKEN_KEY = "afh_admin_token";
  const esc = (s) =>
    String(s == null ? "" : s).replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;");
  const when = (iso) => {
    if (!iso) return "—";
    const d = new Date(iso.includes("T") ? iso : iso.replace(" ", "T") + "Z");
    return isNaN(d) ? iso : d.toLocaleString(undefined, { month: "short", day: "numeric", hour: "2-digit", minute: "2-digit" });
  };

  let token = localStorage.getItem(TOKEN_KEY);

  async function api(path, opts = {}) {
    const headers = Object.assign({}, opts.headers || {});
    if (token) headers.Authorization = `Bearer ${token}`;
    if (opts.body && !(opts.body instanceof FormData)) headers["Content-Type"] = "application/json";
    const res = await fetch(path, Object.assign({}, opts, { headers }));
    if (res.status === 401) {
      localStorage.removeItem(TOKEN_KEY);
      token = null;
      showLogin();
      throw new Error("Session expired — sign in again.");
    }
    const data = await res.json().catch(() => ({}));
    if (!res.ok) throw new Error(data.detail || `Request failed (${res.status})`);
    return data;
  }

  function toast(msg) {
    const el = $("#toast");
    el.textContent = msg;
    el.classList.add("is-show");
    clearTimeout(el._t);
    el._t = setTimeout(() => el.classList.remove("is-show"), 3200);
  }

  function showLogin() {
    $("#login-view").hidden = false;
    $("#app-view").hidden = true;
  }
  function showApp(user) {
    $("#login-view").hidden = true;
    $("#app-view").hidden = false;
    $("#who").textContent = user || "admin";
    loadAll();
  }

  /* ---------------- auth ---------------- */
  $("#login-form").addEventListener("submit", async (e) => {
    e.preventDefault();
    const err = $("#login-error");
    err.textContent = "";
    try {
      const res = await fetch("/api/admin/login", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ username: $("#username").value, password: $("#password").value }),
      });
      const data = await res.json().catch(() => ({}));
      if (!res.ok) throw new Error(data.detail || "Sign in failed");
      token = data.access_token;
      localStorage.setItem(TOKEN_KEY, token);
      showApp($("#username").value);
    } catch (ex) {
      err.textContent = ex.message;
    }
  });

  $("#logout").addEventListener("click", async () => {
    localStorage.removeItem(TOKEN_KEY);
    token = null;
    showLogin();
  });

  /* ---------------- tabs ---------------- */
  const TITLES = {
    overview: ["Overview", "Health of the assistant and the knowledge base."],
    documents: ["Knowledge base", "Documents, chunks and ingestion status."],
    conversations: ["Conversations", "Every answer, with its judge score."],
    leads: ["Lead inbox", "Appointment requests and chat-captured contacts."],
    eval: ["Evaluation", "RAGAS-style quality metrics on a fixed question set."],
  };
  $$("[data-tab]").forEach((btn) =>
    btn.addEventListener("click", () => {
      $$("[data-tab]").forEach((b) => b.classList.toggle("is-active", b === btn));
      $$("[data-panel]").forEach((p) => { p.hidden = p.dataset.panel !== btn.dataset.tab; });
      const t = TITLES[btn.dataset.tab] || ["", ""];
      $("#page-title").textContent = t[0];
      $("#page-sub").textContent = t[1];
      if (btn.dataset.tab === "eval") loadEval();
    })
  );

  /* ---------------- loaders ---------------- */
  async function loadStats() {
    const s = await api("/api/admin/stats");
    $("#s-chunks").textContent = s.chunks;
    $("#s-docs").textContent = s.documents;
    $("#s-msgs").textContent = s.messages;
    $("#s-judge").textContent = s.avg_judge ? `${s.avg_judge}/10` : "—";
    $("#model-chip").textContent = s.model;
  }

  async function loadRecent() {
    const rows = await api("/api/admin/messages");
    const userQs = rows.filter((r) => r.role === "user").slice(0, 8);
    const bySession = rows.reduce((acc, r) => { (acc[r.session_id] = acc[r.session_id] || []).push(r); return acc; }, {});
    const tbody = $("#recent-table tbody");
    tbody.innerHTML = userQs.length
      ? userQs.map((r) => {
          const answers = (bySession[r.session_id] || []).filter((m) => m.role === "assistant" && m.id > r.id);
          const score = answers[0] ? answers[0].judge_score : null;
          return `<tr><td>${esc(r.content).slice(0, 120)}</td><td>${score ? `<span class="tag tag--score">${Math.round(score * 10) / 10}</span>` : "—"}</td><td>${when(r.created_at)}</td></tr>`;
        }).join("")
      : `<tr><td colspan="3"><div class="empty-state">No conversations yet. Open the site chat to start one.</div></td></tr>`;
  }

  async function loadDocuments() {
    const docs = await api("/api/admin/documents");
    const tbody = $("#docs-table tbody");
    tbody.innerHTML = docs.length
      ? docs.map((d) => `
        <tr>
          <td><b>${esc(d.filename)}</b></td>
          <td><span class="tag tag--${esc(d.status)}">${esc(d.status)}</span>${d.error ? `<div class="admin-msg" style="margin-top:4px">${esc(d.error).slice(0, 90)}</div>` : ""}</td>
          <td>${d.page_count ?? "—"}</td>
          <td>${d.chunk_count ?? "—"}</td>
          <td class="mono">${when(d.created_at)}</td>
          <td><button class="btn btn--ghost btn--sm" data-del="${esc(d.id)}">Delete</button></td>
        </tr>`).join("")
      : `<tr><td colspan="6"><div class="empty-state">No documents yet.</div></td></tr>`;

    $$("[data-del]").forEach((btn) =>
      btn.addEventListener("click", async () => {
        if (!confirm("Delete this document and its chunks?")) return;
        try { await api(`/api/admin/documents/${btn.dataset.del}`, { method: "DELETE" }); toast("Deleted"); loadAll(); }
        catch (e) { toast(e.message); }
      })
    );
  }

  async function loadLeads() {
    const leads = await api("/api/admin/leads");
    $("#lead-count").textContent = `${leads.length} total`;
    const tbody = $("#leads-table tbody");
    tbody.innerHTML = leads.length
      ? leads.map((l) => `
        <tr>
          <td><b>${esc(l.name)}</b></td>
          <td class="mono">${esc(l.phone || "")}${l.phone && l.email ? "<br>" : ""}${esc(l.email || "")}</td>
          <td>${esc(l.company || "—")}</td>
          <td style="max-width:320px">${esc((l.message || "").slice(0, 160))}</td>
          <td><span class="tag tag--new">${esc(l.source)}</span></td>
          <td class="mono">${when(l.created_at)}</td>
        </tr>`).join("")
      : `<tr><td colspan="6"><div class="empty-state">No leads yet.</div></td></tr>`;
  }

  async function loadConversations() {
    const rows = await api("/api/admin/messages");
    const log = $("#chat-log");
    if (!rows.length) {
      log.innerHTML = `<div class="empty-state">No conversations yet.</div>`;
      return;
    }
    const sessions = {};
    rows.forEach((r) => { (sessions[r.session_id] = sessions[r.session_id] || []).push(r); });
    const ordered = Object.entries(sessions).slice(0, 40);
    log.innerHTML = ordered.map(([sid, msgs]) => {
      const q = msgs.filter((m) => m.role === "user")[0];
      const a = msgs.filter((m) => m.role === "assistant")[0];
      if (!q) return "";
      return `<article class="log-row">
        <div class="log-meta">
          <span class="mono">${esc(sid)}</span>
          <span>${when(q.created_at)}</span>
          ${a && a.judge_score ? `<span class="tag tag--score">judge ${Math.round(a.judge_score * 10) / 10}/10</span>` : ""}
          ${a && a.latency_ms ? `<span>${Math.round(a.latency_ms / 100) / 10}s</span>` : ""}
        </div>
        <div class="log-q">Q — ${esc(q.content)}</div>
        <div class="log-a">${esc((a && a.content) || "(no answer recorded)")}</div>
      </article>`;
    }).join("");
  }

  async function loadEval() {
    try {
      const data = await api("/api/admin/eval");
      const body = $("#eval-body");
      if (!data.available) {
        body.innerHTML = `<p class="admin-msg">No evaluation run found. Run <code>bun run eval</code> in the project root, then refresh.</p>`;
        $("#eval-meta").textContent = "";
        return;
      }
      $("#eval-meta").textContent = `${data.questions || "?"} questions · ${when(data.ran_at)}`;
      const metrics = ["faithfulness", "answer_relevancy", "context_precision", "context_recall"];
      const labels = { faithfulness: "Faithfulness", answer_relevancy: "Answer relevancy", context_precision: "Context precision", context_recall: "Context recall" };
      const pct = (v) => Math.round((v || 0) * 100);
      body.innerHTML = `
        <div class="eval-grid">
          ${metrics.map((m) => `<div class="eval-metric">
            <span>${labels[m]}</span><b>${pct(data.scores?.[m])}%</b>
            <div class="bar"><i style="width:${pct(data.scores?.[m])}%"></i></div>
          </div>`).join("")}
        </div>
        <div class="table-wrap"><table class="data">
          <thead><tr><th>Question</th><th>Faith.</th><th>Relev.</th><th>Prec.</th><th>Recall</th></tr></thead>
          <tbody>
            ${(data.rows || []).map((r) => `<tr>
              <td>${esc(r.question).slice(0, 110)}</td>
              <td>${pct(r.faithfulness)}%</td><td>${pct(r.answer_relevancy)}%</td>
              <td>${pct(r.context_precision)}%</td><td>${pct(r.context_recall)}%</td>
            </tr>`).join("")}
          </tbody>
        </table></div>
        <p class="admin-msg" style="margin-top:12px">Overall score: <b>${pct(data.scores?.overall)}%</b> across ${data.questions} questions · model ${esc(data.model || "")}</p>`;
    } catch (e) {
      $("#eval-body").innerHTML = `<p class="admin-msg">${esc(e.message)}</p>`;
    }
  }

  async function loadAll() {
    try {
      await Promise.all([loadStats(), loadRecent(), loadDocuments(), loadLeads(), loadConversations()]);
    } catch (e) {
      toast(e.message);
    }
  }

  $("#refresh").addEventListener("click", () => { loadAll(); toast("Refreshed"); });

  /* ---------------- upload ---------------- */
  const dz = $("#dropzone");
  const fileInput = $("#file");
  dz.addEventListener("click", () => fileInput.click());
  dz.addEventListener("dragover", (e) => { e.preventDefault(); dz.classList.add("is-drag"); });
  dz.addEventListener("dragleave", () => dz.classList.remove("is-drag"));
  dz.addEventListener("drop", (e) => {
    e.preventDefault();
    dz.classList.remove("is-drag");
    if (e.dataTransfer.files[0]) upload(e.dataTransfer.files[0]);
  });
  fileInput.addEventListener("change", () => { if (fileInput.files[0]) upload(fileInput.files[0]); });

  async function upload(file) {
    const msg = $("#upload-msg");
    msg.textContent = `Uploading ${file.name}…`;
    const fd = new FormData();
    fd.append("file", file);
    try {
      await api("/api/admin/upload-pdf", { method: "POST", body: fd });
      msg.textContent = "Queued — embeddings are being generated. This list refreshes every few seconds.";
      setTimeout(loadAll, 4000);
      setTimeout(loadAll, 12000);
    } catch (e) {
      msg.textContent = e.message;
    }
  }

  $("#reindex").addEventListener("click", async () => {
    try {
      await api("/api/admin/reindex", { method: "POST" });
      toast("Re-indexing the dossier…");
      setTimeout(loadAll, 6000);
      setTimeout(loadAll, 20000);
    } catch (e) { toast(e.message); }
  });

  /* ---------------- boot ---------------- */
  if (token) showApp(); else showLogin();
})();
