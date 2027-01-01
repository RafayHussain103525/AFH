/* ============================================================
   Ali Fatima Hospital — site behaviour
   Vanilla JS. No libraries. ~9 KB.
   ============================================================ */
(function () {
  "use strict";

  const $ = (sel, root = document) => root.querySelector(sel);
  const $$ = (sel, root = document) => Array.from(root.querySelectorAll(sel));
  const icon = (name, cls = "ico") =>
    `<svg class="${cls}" aria-hidden="true" focusable="false"><use href="assets/icons.svg#${name}"></use></svg>`;
  const reduceMotion = window.matchMedia("(prefers-reduced-motion: reduce)").matches;

  // Hidden-before-reveal is only applied when JS + motion are both available.
  if (!reduceMotion) document.documentElement.classList.add("js-motion");

  /* ---------------- header / scroll ---------------- */
  const header = $(".header");
  const progress = $(".progress");

  function onScroll() {
    const y = window.scrollY || document.documentElement.scrollTop;
    if (header) header.classList.toggle("is-stuck", y > 8);
    if (progress) {
      const h = document.documentElement.scrollHeight - window.innerHeight;
      progress.style.width = `${h > 0 ? Math.min(100, (y / h) * 100) : 0}%`;
    }
  }
  window.addEventListener("scroll", onScroll, { passive: true });
  onScroll();

  /* ---------------- mobile nav ---------------- */
  const burger = $(".burger");
  const mobileNav = $(".mobile-nav");
  if (burger && mobileNav) {
    burger.addEventListener("click", () => {
      const open = burger.getAttribute("aria-expanded") === "true";
      burger.setAttribute("aria-expanded", String(!open));
      mobileNav.classList.toggle("is-open", !open);
    });
    $$("a", mobileNav).forEach((a) =>
      a.addEventListener("click", () => {
        burger.setAttribute("aria-expanded", "false");
        mobileNav.classList.remove("is-open");
      })
    );
  }

  /* ---------------- reveal on scroll ---------------- */
  const reveals = $$(".reveal, .reveal-img");
  if (reveals.length) {
    if (reduceMotion || !("IntersectionObserver" in window)) {
      reveals.forEach((el) => el.classList.add("is-in"));
    } else {
      const io = new IntersectionObserver(
        (entries) => {
          entries.forEach((entry) => {
            if (!entry.isIntersecting) return;
            entry.target.classList.add("is-in");
            io.unobserve(entry.target);
          });
        },
        { threshold: 0.12, rootMargin: "0px 0px -8% 0px" }
      );
      reveals.forEach((el, i) => {
        if (!el.style.getPropertyValue("--d") && el.dataset.stagger !== "off") {
          el.style.setProperty("--d", `${Math.min(i % 6, 5) * 70}ms`);
        }
        io.observe(el);
      });
      // Failsafe: never leave content invisible if the observer misses something.
      setTimeout(() => {
        $$(".reveal:not(.is-in), .reveal-img:not(.is-in)").forEach((el) => el.classList.add("is-in"));
      }, 3500);
    }
  }

  /* ---------------- count-up numbers ---------------- */
  const counters = $$("[data-count]");
  if (counters.length && !reduceMotion && "IntersectionObserver" in window) {
    const run = (el) => {
      const target = parseFloat(el.dataset.count);
      const decimals = Number(el.dataset.decimals || 0);
      const suffix = el.dataset.suffix || "";
      const dur = 1300;
      const start = performance.now();
      const fmt = (n) => n.toLocaleString("en-US", { minimumFractionDigits: decimals, maximumFractionDigits: decimals });
      const tick = (now) => {
        const p = Math.min(1, (now - start) / dur);
        const eased = 1 - Math.pow(1 - p, 3);
        el.textContent = fmt(target * eased) + suffix;
        if (p < 1) requestAnimationFrame(tick);
        else el.textContent = fmt(target) + suffix;
      };
      requestAnimationFrame(tick);
    };
    const co = new IntersectionObserver(
      (entries) => {
        entries.forEach((e) => {
          if (e.isIntersecting) {
            run(e.target);
            co.unobserve(e.target);
          }
        });
      },
      { threshold: 0.5 }
    );
    counters.forEach((el) => co.observe(el));
  }

  /* ---------------- unified search ---------------- */
  const searchInput = $("#site-search");
  const searchBox = $("#search-results");
  if (searchInput && searchBox) {
    const pages = [
      { label: "Book an appointment", kind: "Page", href: "appointments.html", keys: "appointment booking opd timings schedule" },
      { label: "All departments & specialities", kind: "Page", href: "departments.html", keys: "departments specialities services units" },
      { label: "Find a doctor", kind: "Page", href: "doctors.html", keys: "doctor consultant team physician" },
      { label: "Emergency & visiting information", kind: "Page", href: "contact.html", keys: "emergency visiting hours contact address map phone" },
      { label: "About Ali Fatima Hospital", kind: "Page", href: "about.html", keys: "about history vision mission madinah foundation leadership" },
      { label: "Free & subsidised care", kind: "Page", href: "about.html#charity", keys: "free charity zakat donation subsidised welfare" },
      { label: "Research & clinicopathological conference", kind: "Page", href: "research.html", keys: "research publications study cpc conference journal clinical audit" },
      { label: "Achievements, certifications & awards", kind: "Page", href: "achievements.html", keys: "achievement award certification iso phc pmdc cpsp pnra phota pbta licence accreditation" },
      { label: "News & events", kind: "Page", href: "news.html", keys: "news events seminar campaign dialysis dengue breast cancer media" },
      { label: "Blog & health library", kind: "Page", href: "blog.html", keys: "blog health library article awareness kidney dengue chest pain surgery" },
    ];
    const index = [
      ...(window.SPECIALTIES || []).map((s) => ({
        label: s.name, kind: "Speciality", href: `departments.html#${s.name.toLowerCase().replace(/[^a-z]+/g, "-")}`,
        keys: `${s.name} ${s.blurb}`,
      })),
      ...(window.DOCTORS || []).map((d) => ({
        label: d.name, kind: "Doctor", href: `doctors.html?q=${encodeURIComponent(d.name)}`,
        keys: `${d.name} ${d.dept} ${d.role}`,
      })),
      ...pages,
    ];

    const norm = (s) => s.toLowerCase().replace(/\s+/g, " ");
    const render = (items) => {
      if (!items.length) {
        searchBox.innerHTML = `<div class="r-empty">No match. Try “cardiology”, “dialysis”, “emergency” or call ${window.AFH?.phone || "042-35459806"}.</div>`;
      } else {
        searchBox.innerHTML = items
          .slice(0, 7)
          .map((it) => `<a href="${it.href}">${icon("i-arrow")}<span>${it.label}</span><span class="r-kind">${it.kind}</span></a>`)
          .join("");
      }
      searchBox.classList.add("is-open");
    };
    const search = () => {
      const q = norm(searchInput.value.trim());
      if (!q) { searchBox.classList.remove("is-open"); return; }
      const items = index.filter((it) => norm(it.keys).includes(q) || norm(it.label).includes(q));
      render(items);
    };
    searchInput.addEventListener("input", search);
    searchInput.addEventListener("focus", () => { if (searchInput.value.trim()) search(); });
    searchInput.addEventListener("keydown", (e) => {
      if (e.key === "Enter") {
        e.preventDefault();
        const first = $("a", searchBox);
        if (first) window.location.href = first.getAttribute("href");
        else window.location.href = `doctors.html?q=${encodeURIComponent(searchInput.value.trim())}`;
      }
      if (e.key === "Escape") searchBox.classList.remove("is-open");
    });
    document.addEventListener("click", (e) => {
      if (!searchBox.contains(e.target) && e.target !== searchInput) searchBox.classList.remove("is-open");
    });
  }

  /* ---------------- dynamic grids ---------------- */
  const specGrid = $("#spec-grid");
  if (specGrid && window.SPECIALTIES) {
    specGrid.innerHTML = window.SPECIALTIES.slice(0, 8)
      .map((s, i) => `
      <a class="spec-card reveal" href="departments.html#${s.name.toLowerCase().replace(/[^a-z]+/g, "-")}" style="--d:${(i % 4) * 60}ms">
        <span class="s-ico">${icon(s.icon)}</span>
        <b>${s.name}</b>
        <small>${s.blurb}</small>
        <span class="s-go">Explore ${icon("i-arrow")}</span>
      </a>`)
      .join("");
    $$(".reveal", specGrid).forEach((el) => el.classList.add("is-in"));
  }

  const deptGrid = $("#dept-grid");
  if (deptGrid && window.SPECIALTIES) {
    const groups = [
      { id: "medicine", title: "Medicine & allied", items: window.SPECIALTIES.filter((s) => s.group === "medicine") },
      { id: "surgery", title: "Surgery & allied", items: window.SPECIALTIES.filter((s) => s.group === "surgery") },
    ];
    deptGrid.innerHTML = groups
      .map((g) => `
        <div class="dept-group" style="grid-column:1/-1">
          <h2 style="font-size:1.5rem;margin-bottom:14px">${g.title}</h2>
          <div class="dept-grid">
            ${g.items.map((s) => `
              <article class="dept-card" id="${s.name.toLowerCase().replace(/[^a-z]+/g, "-")}">
                <span class="s-ico">${icon(s.icon)}</span>
                <div><b>${s.name}</b><p>${s.blurb}</p>
                ${s.name === "Nephrology & Dialysis" ? '<span class="tag">Dialysis unit on site</span>' : ""}
                ${s.name === "Neurosurgery" ? '<span class="tag">Since Nov 2023</span>' : ""}</div>
              </article>`).join("")}
          </div>
        </div>`)
      .join("");
  }

  const unitGrid = $("#unit-grid");
  if (unitGrid && window.UNITS) {
    unitGrid.innerHTML = window.UNITS.map((u) => `
      <article class="dept-card">
        <span class="s-ico">${icon(u.icon)}</span>
        <div><b>${u.name}</b><p>${u.desc}</p></div>
      </article>`).join("");
  }

  /* ---------------- doctors ---------------- */
  const doctorGrid = $("#doctor-grid");
  if (doctorGrid && window.DOCTORS) {
    const params = new URLSearchParams(window.location.search);
    let query = (params.get("q") || "").trim();
    let filter = "all";
    const initials = (name) =>
      name.replace(/^(Dr\.|Prof\.|Mr\.|Ms\.|Madam)\s*/i, "").split(/\s+/).slice(0, 2).map((w) => w[0]).join("").toUpperCase();

    const draw = () => {
      const q = query.toLowerCase();
      const rows = window.DOCTORS.filter((d) => {
        const matchQ = !q || `${d.name} ${d.dept} ${d.role} ${d.note}`.toLowerCase().includes(q);
        const matchF = filter === "all" || d.tags.includes(filter);
        return matchQ && matchF;
      });
      doctorGrid.innerHTML = rows.length
        ? rows.map((d) => `
          <article class="doctor-card reveal is-in">
            <div class="avatar" aria-hidden="true">${initials(d.name)}</div>
            <b>${d.name}</b>
            <span class="role">${d.role}</span>
            <span class="spec">${d.dept}</span>
            <p style="font-size:.82rem;color:var(--muted);margin:10px 0 0">${d.note}</p>
            <div class="doc-foot">
              <span>${icon("i-stethoscope")} AFH Lahore</span>
              <a href="appointments.html?doctor=${encodeURIComponent(d.name)}">Request ${icon("i-arrow")}</a>
            </div>
          </article>`).join("")
        : `<div class="empty-state" style="grid-column:1/-1">No consultant matches that search. Call ${window.AFH.phone} and our team will guide you.</div>`;
    };
    const input = $("#doctor-search");
    if (input) {
      input.value = query;
      input.addEventListener("input", () => { query = input.value; draw(); });
    }
    $$("[data-filter]").forEach((btn) =>
      btn.addEventListener("click", () => {
        filter = btn.dataset.filter;
        $$("[data-filter]").forEach((b) => b.setAttribute("aria-pressed", String(b === btn)));
        draw();
      })
    );
    draw();
  }

  /* ---------------- hero slideshow ---------------- */
  const heroSlides = document.getElementById("hero-slides");
  if (heroSlides) {
    const slides = Array.from(heroSlides.querySelectorAll("img.slide"));
    const dots = Array.from(heroSlides.querySelectorAll(".slide-dots button"));
    if (slides.length > 1) {
      const still = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
      let at = 0;
      let timer = null;
      const show = (n) => {
        at = (n + slides.length) % slides.length;
        slides.forEach((s, k) => s.classList.toggle("is-active", k === at));
        dots.forEach((d, k) => {
          d.classList.toggle("is-active", k === at);
          d.setAttribute("aria-selected", k === at ? "true" : "false");
        });
      };
      const stop = () => { if (timer) { clearInterval(timer); timer = null; } };
      const play = () => {
        if (still) return;
        stop();
        timer = setInterval(() => show(at + 1), 6000);
      };
      dots.forEach((dot, k) => dot.addEventListener("click", () => { show(k); play(); }));
      heroSlides.addEventListener("mouseenter", stop);
      heroSlides.addEventListener("mouseleave", play);
      heroSlides.addEventListener("focusin", stop);
      document.addEventListener("visibilitychange", () => (document.hidden ? stop() : play()));
      play();
    }
  }

  /* ---------------- milestones carousel ---------------- */
  const track = $("#story-track");
  if (track && window.MILESTONES) {
    track.innerHTML = window.MILESTONES.map((m) => `
      <article class="story">
        <span class="quote-mark" aria-hidden="true">“</span>
        <div>
          <span class="chip">${m.date}</span>
          <h3 style="margin:12px 0 8px;font-size:1.08rem">${m.title}</h3>
          <p style="font-style:normal">${m.text}</p>
        </div>
      </article>`).join("");

    const cards = $$(".story", track);
    const dots = $("#story-dots");
    let index = 0;
    const perView = () => (window.innerWidth <= 720 ? 1 : window.innerWidth <= 1100 ? 2 : 3);
    const maxIndex = () => Math.max(0, cards.length - perView());

    if (dots) dots.innerHTML = cards.map((_, i) => `<i${i === 0 ? ' class="is-active"' : ""}></i>`).join("");

    const go = (i) => {
      index = Math.max(0, Math.min(i, maxIndex()));
      const card = cards[0];
      if (!card) return;
      const step = card.getBoundingClientRect().width + 18;
      track.style.transform = `translateX(-${index * step}px)`;
      if (dots) $$("i", dots).forEach((d, di) => d.classList.toggle("is-active", di === index));
    };
    const prev = $("#story-prev");
    const next = $("#story-next");
    prev?.addEventListener("click", () => go(index - 1));
    next?.addEventListener("click", () => go(index + 1));
    window.addEventListener("resize", () => go(index), { passive: true });

    if (!reduceMotion) {
      let timer = setInterval(() => go(index >= maxIndex() ? 0 : index + 1), 6500);
      const shell = $("#story-shell");
      shell?.addEventListener("mouseenter", () => clearInterval(timer));
      shell?.addEventListener("mouseleave", () => {
        timer = setInterval(() => go(index >= maxIndex() ? 0 : index + 1), 6500);
      });
    }
  }

  /* ---------------- news ---------------- */
  const newsGrid = $("#news-grid");
  if (newsGrid && window.NEWS) {
    newsGrid.innerHTML = window.NEWS.map((n) => `
      <article class="news-card reveal">
        <div class="n-img"><img src="${n.img.src}" srcset="${n.img.srcset}" sizes="(max-width: 620px) 100vw, (max-width: 1000px) 50vw, 32vw" alt="${n.title}" loading="lazy" decoding="async" width="${n.img.w}" height="${n.img.h}"></div>
        <div class="n-body">
          <span class="n-meta">${n.tag}</span>
          <h3>${n.title}</h3>
          <p>${n.text}</p>
          <a class="link-arrow" href="about.html#milestones">Read the story ${icon("i-arrow")}</a>
        </div>
      </article>`).join("");
    $$(".reveal", newsGrid).forEach((el) => el.classList.add("is-in"));
  }

  /* ---------------- forms ---------------- */
  const forms = $$("form[data-lead-form]");
  forms.forEach((form) => {
    const status = $(".form-status", form);
    const submit = $('button[type="submit"]', form);
    if (form.dataset.prefillDoctor) {
      const doc = new URLSearchParams(window.location.search).get("doctor");
      const note = $("#message", form);
      if (doc && note) note.value = `Consultation requested with ${doc}.`;
    }
    form.addEventListener("submit", async (e) => {
      e.preventDefault();
      const data = Object.fromEntries(new FormData(form).entries());
      if (!data.name || !data.name.trim()) return show("Please share your name.", false);
      if (!data.phone && !data.email) return show("Add a phone number or email so we can reach you.", false);
      if (submit) { submit.disabled = true; submit.dataset.label = submit.textContent; submit.textContent = "Sending…"; }
      try {
        const res = await fetch("/api/lead", {
          method: "POST",
          headers: { "Content-Type": "application/json" },
          body: JSON.stringify({
            name: data.name,
            phone: data.phone,
            email: data.email,
            department: data.department || data.subject,
            message: data.message,
            source: form.dataset.source || "form",
          }),
        });
        const out = await res.json().catch(() => ({}));
        if (!res.ok) throw new Error(out.detail || "Something went wrong.");
        show(out.message || "Received — our team will contact you shortly.", true);
        form.reset();
      } catch (err) {
        show(err.message || "Could not send. Please call 042-35459806.", false);
      } finally {
        if (submit) { submit.disabled = false; submit.textContent = submit.dataset.label || "Send request"; }
      }
    });
    function show(message, ok) {
      if (!status) return;
      status.textContent = message;
      status.className = `form-status ${ok ? "is-ok" : "is-err"}`;
    }
  });

  /* ---------------- footer year ---------------- */
  $$("[data-year]").forEach((el) => { el.textContent = new Date().getFullYear(); });
})();

/* ============================================================
   Fatima Care AI — streaming chat widget
   ============================================================ */
(function () {
  "use strict";
  if (document.body.classList.contains("admin-body")) return;

  const reduceMotion = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
  const sessionId =
    localStorage.getItem("afh_session") ||
    (() => { const id = "afh_" + Math.random().toString(36).slice(2, 10); localStorage.setItem("afh_session", id); return id; })();

  const starters = [
    "Book an appointment",
    "Where are you located?",
    "Do you have dialysis?",
    "What does treatment cost?",
  ];

  const wrap = document.createElement("div");
  wrap.innerHTML = `
    <button class="chat-launcher" id="chat-open" aria-expanded="false" aria-controls="chat-panel">
      <span class="live-dot" aria-hidden="true"></span>
      <svg class="ico" aria-hidden="true"><use href="assets/icons.svg#i-chat"></use></svg>
      Ask Fatima Care AI
    </button>

    <section class="chat-panel" id="chat-panel" role="dialog" aria-modal="false" aria-label="Fatima Care AI assistant">
      <header class="chat-head">
        <span class="avatar-img"><svg class="ico" aria-hidden="true"><use href="assets/icons.svg#i-stethoscope"></use></svg></span>
        <div>
          <b>Fatima Care AI</b>
          <span><i></i> Answers from AFH's own records</span>
        </div>
        <button class="chat-close" id="chat-close" aria-label="Close assistant">
          <svg class="ico" aria-hidden="true"><use href="assets/icons.svg#i-close"></use></svg>
        </button>
      </header>

      <div class="chat-body" id="chat-body" aria-live="polite"></div>

      <div class="chat-starters" id="chat-starters">
        ${starters.map((s) => `<button class="chat-starter" type="button">${s}</button>`).join("")}
      </div>

      <div class="chat-cta-row">
        <a href="tel:+924235459806"><svg class="ico" aria-hidden="true"><use href="assets/icons.svg#i-phone"></use></svg> ${window.AFH?.phone || "042-35459806"}</a>
        <a href="appointments.html"><svg class="ico" aria-hidden="true"><use href="assets/icons.svg#i-calendar"></use></svg> Book OPD</a>
      </div>

      <form class="chat-foot" id="chat-form">
        <div class="chat-form">
          <label class="sr-only" for="chat-input">Your question</label>
          <textarea id="chat-input" rows="1" placeholder="Ask about OPD, doctors, reports, visiting…" maxlength="600"></textarea>
          <button class="chat-send" id="chat-send" type="submit" aria-label="Send message">
            <svg class="ico" aria-hidden="true"><use href="assets/icons.svg#i-send"></use></svg>
          </button>
        </div>
        <p class="chat-disclaimer">Not a doctor — for emergencies call <a href="tel:1122">1122</a> or ${window.AFH?.phone || "042-35459806"}.</p>
      </form>
    </section>`;
  document.body.appendChild(wrap);

  const panel = document.getElementById("chat-panel");
  const openBtn = document.getElementById("chat-open");
  const closeBtn = document.getElementById("chat-close");
  const body = document.getElementById("chat-body");
  const form = document.getElementById("chat-form");
  const input = document.getElementById("chat-input");

  let busy = false;
  let greeted = false;

  function toggle(open) {
    panel.classList.toggle("is-open", open);
    openBtn.hidden = open;
    openBtn.setAttribute("aria-expanded", String(open));
    if (open) {
      if (!greeted) {
        greeted = true;
        addMessage("ai", "Assalam-o-Alaikum. I'm Fatima Care AI, the assistant for **Ali Fatima Hospital, Lahore**. I can help with departments, doctors, OPD and appointments, visiting, reports and how to reach us.\n\nWhat would you like to know?");
      }
      setTimeout(() => input.focus(), 250);
    }
  }
  openBtn.addEventListener("click", () => toggle(true));
  closeBtn.addEventListener("click", () => toggle(false));
  document.addEventListener("keydown", (e) => { if (e.key === "Escape" && panel.classList.contains("is-open")) toggle(false); });

  /* ---- tiny markdown renderer (safe: escapes first) ---- */
  function esc(s) {
    return s.replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;");
  }
  function inline(s) {
    return s
      .replace(/\[([^\]]+)\]\((https?:\/\/[^\s)]+)\)/g, '<a href="$2" target="_blank" rel="noopener">$1</a>')
      .replace(/\*\*([^*]+)\*\*/g, "<strong>$1</strong>")
      .replace(/(^|[\s(])\*([^*\n]+)\*/g, "$1<em>$2</em>")
      .replace(/`([^`]+)`/g, "<code>$1</code>");
  }
  function markdown(src) {
    const lines = esc(src).split("\n");
    let out = "";
    let list = null;
    const closeList = () => { if (list) { out += `</${list}>`; list = null; } };
    for (const raw of lines) {
      const line = raw.trim();
      if (!line) { closeList(); continue; }
      let m;
      if ((m = line.match(/^#{1,4}\s+(.*)$/))) { closeList(); out += `<p><strong>${inline(m[1])}</strong></p>`; continue; }
      if ((m = line.match(/^[-*•]\s+(.*)$/))) {
        if (list !== "ul") { closeList(); out += "<ul>"; list = "ul"; }
        out += `<li>${inline(m[1])}</li>`;
        continue;
      }
      if ((m = line.match(/^\d+\.\s+(.*)$/))) {
        if (list !== "ol") { closeList(); out += "<ol>"; list = "ol"; }
        out += `<li>${inline(m[1])}</li>`;
        continue;
      }
      closeList();
      out += `<p>${inline(line)}</p>`;
    }
    closeList();
    return out;
  }

  function addMessage(role, text) {
    const el = document.createElement("div");
    el.className = `msg msg--${role === "user" ? "user" : "ai"}`;
    el.innerHTML = `<div class="bubble">${markdown(text)}</div>`;
    body.appendChild(el);
    body.scrollTop = body.scrollHeight;
    return el;
  }

  function scrollDown() {
    if (body.scrollHeight - body.scrollTop - body.clientHeight < 180) body.scrollTop = body.scrollHeight;
  }

  function setTyping(on) {
    const existing = document.getElementById("typing-row");
    if (on && !existing) {
      const el = document.createElement("div");
      el.className = "msg msg--ai";
      el.id = "typing-row";
      el.innerHTML = `<div class="bubble"><span class="typing" aria-label="Assistant is typing"><i></i><i></i><i></i></span></div>`;
      body.appendChild(el);
      body.scrollTop = body.scrollHeight;
    } else if (!on && existing) existing.remove();
  }

  async function ask(question) {
    if (busy || !question.trim()) return;
    busy = true;
    const sendBtn = document.getElementById("chat-send");
    if (sendBtn) sendBtn.disabled = true;
    const startersEl = document.getElementById("chat-starters");
    if (startersEl) startersEl.style.display = "none";

    addMessage("user", question);
    input.value = "";
    input.style.height = "auto";
    setTyping(true);

    const bubbleEl = document.createElement("div");
    bubbleEl.className = "msg msg--ai";
    bubbleEl.innerHTML = '<div class="bubble"></div>';
    const bubble = bubbleEl.querySelector(".bubble");
    let text = "";
    let sources = [];
    let started = false;

    const paint = () => {
      bubble.innerHTML = markdown(text);
      scrollDown();
    };

    try {
      const res = await fetch("/api/chat", {
        method: "POST",
        headers: { "Content-Type": "application/json", Accept: "text/event-stream" },
        body: JSON.stringify({ query: question, session_id: sessionId }),
      });
      if (!res.ok || !res.body) {
        const err = await res.json().catch(() => ({}));
        throw new Error(err.detail || "The assistant is unavailable right now.");
      }
      const reader = res.body.getReader();
      const decoder = new TextDecoder();
      let buffer = "";

      for (;;) {
        const { value, done } = await reader.read();
        if (done) break;
        buffer += decoder.decode(value, { stream: true });
        const frames = buffer.split("\n\n");
        buffer = frames.pop() || "";
        for (const frame of frames) {
          const ev = /^event:\s*(.+)$/m.exec(frame);
          const dataLine = /^data:\s*(.+)$/m.exec(frame);
          if (!ev || !dataLine) continue;
          let payload;
          try { payload = JSON.parse(dataLine[1]); } catch { continue; }

          if (ev[1] === "token") {
            if (!started) { setTyping(false); body.appendChild(bubbleEl); started = true; }
            text += payload.t;
            paint();
          } else if (ev[1] === "sources") {
            sources = Array.isArray(payload) ? payload : [];
          } else if (ev[1] === "replace") {
            text = "";
            paint();
          } else if (ev[1] === "done") {
            if (!started) { setTyping(false); body.appendChild(bubbleEl); started = true; }
            if (payload.message && payload.message.length > text.length) text = payload.message;
            paint();
            if (sources.length) {
              const uniq = [];
              sources.forEach((s) => {
                if (!uniq.some((u) => u.title === s.title && u.page === s.page)) uniq.push(s);
              });
              const box = document.createElement("div");
              box.className = "sources";
              box.innerHTML = `<b>From our records</b>${uniq.slice(0, 3).map((s) => `<span>${esc(s.title || "AFH dossier")}${s.page ? ` · p. ${s.page}` : ""}</span>`).join("")}`;
              bubble.appendChild(box);
              scrollDown();
            }
          } else if (ev[1] === "judge" && payload && payload.overall) {
            const badge = document.createElement("div");
            badge.className = "judge";
            badge.innerHTML = `<i></i> Quality check ${Math.round(payload.overall * 10) / 10}/10`;
            bubble.appendChild(badge);
          } else if (ev[1] === "error") {
            if (!started) { setTyping(false); body.appendChild(bubbleEl); started = true; }
            text = payload.message || "Something went wrong. Please call us.";
            paint();
          }
        }
      }
      if (!started) {
        setTyping(false);
        body.appendChild(bubbleEl);
        bubble.innerHTML = markdown("I could not reach the knowledge base just now. Please call **042-35459806** and our team will help you directly.");
      }
    } catch (err) {
      setTyping(false);
      if (!started) body.appendChild(bubbleEl);
      bubble.innerHTML = markdown(`I'm having trouble connecting right now. Please call **${window.AFH?.phone || "042-35459806"}** or use the [appointment form](appointments.html).`);
    } finally {
      setTyping(false);
      busy = false;
      if (sendBtn) sendBtn.disabled = false;
      scrollDown();
    }
  }

  form.addEventListener("submit", (e) => {
    e.preventDefault();
    ask(input.value);
  });
  input.addEventListener("keydown", (e) => {
    if (e.key === "Enter" && !e.shiftKey) {
      e.preventDefault();
      ask(input.value);
    }
  });
  input.addEventListener("input", () => {
    input.style.height = "auto";
    input.style.height = `${Math.min(input.scrollHeight, 110)}px`;
  });
  document.querySelectorAll(".chat-starter").forEach((btn) =>
    btn.addEventListener("click", () => ask(btn.textContent))
  );

  if (!reduceMotion && !sessionStorage.getItem("afh_chat_nudge")) {
    setTimeout(() => {
      if (!panel.classList.contains("is-open")) {
        openBtn.style.animation = "float-slow 3s ease-in-out 1";
        sessionStorage.setItem("afh_chat_nudge", "1");
      }
    }, 9000);
  }
})();

/* ============================================================
   Photography: blur-up swap and gallery lightbox
   ============================================================ */
(function () {
  "use strict";

  const $$ = (sel, root = document) => Array.from(root.querySelectorAll(sel));

  // Only hide an image once we know it has not arrived yet, so a JS failure
  // never leaves the page with blank spaces.
  $$("img[data-lqip]").forEach((img) => {
    if (img.complete) return;
    img.classList.add("is-pending");
    const reveal = () => img.classList.remove("is-pending");
    img.addEventListener("load", reveal, { once: true });
    img.addEventListener("error", reveal, { once: true });
  });

  const grid = document.getElementById("photo-grid");
  if (!grid) return;
  const photos = $$(".photo", grid);
  if (!photos.length) return;

  // Masonry: every photo is placed in whole grid rows, so the columns pack
  // tightly instead of leaving the ragged holes CSS columns produce.
  let masonryTimer = 0;
  const layoutMasonry = () => {
    const rowH = parseFloat(getComputedStyle(grid).gridAutoRows) || 4;
    // rows carry no gap, so the 16px breathing room is baked into the span
    const gap = parseFloat(getComputedStyle(grid).columnGap) || 16;
    photos.forEach((fig) => {
      const h = fig.getBoundingClientRect().height;
      fig.style.gridRowEnd = `span ${Math.max(1, Math.ceil((h + gap) / rowH))}`;
    });
  };
  const queueMasonry = () => {
    clearTimeout(masonryTimer);
    masonryTimer = setTimeout(layoutMasonry, 120);
  };
  layoutMasonry();
  addEventListener("resize", queueMasonry);
  addEventListener("load", layoutMasonry, { once: true });
  photos.forEach((fig) => {
    const img = fig.querySelector("img");
    if (img && !img.complete) img.addEventListener("load", queueMasonry, { once: true });
  });

  const box = document.createElement("figure");
  box.className = "lightbox";
  box.setAttribute("role", "dialog");
  box.setAttribute("aria-modal", "true");
  box.setAttribute("aria-label", "Hospital photograph");
  box.innerHTML =
    '<button type="button" class="lightbox__close" aria-label="Close image">&times;</button>' +
    '<img alt=""><figcaption></figcaption>';
  document.body.appendChild(box);

  const big = box.querySelector("img");
  const caption = box.querySelector("figcaption");
  const closeBtn = box.querySelector(".lightbox__close");
  let opener = null;

  const close = () => {
    box.classList.remove("is-open");
    document.body.classList.remove("lightbox-open");
    if (opener) opener.focus();
  };

  const open = (fig) => {
    opener = fig;
    const img = fig.querySelector("img");
    big.src = fig.dataset.full || img.currentSrc || img.src;
    big.alt = fig.dataset.caption || "";
    caption.textContent = fig.dataset.caption || "";
    box.classList.add("is-open");
    document.body.classList.add("lightbox-open");
    closeBtn.focus();
  };

  photos.forEach((fig) => {
    fig.tabIndex = 0;
    fig.setAttribute("role", "button");
    fig.addEventListener("click", () => open(fig));
    fig.addEventListener("keydown", (e) => {
      if (e.key === "Enter" || e.key === " ") {
        e.preventDefault();
        open(fig);
      }
    });
  });

  box.addEventListener("click", (e) => {
    if (e.target === box || e.target.closest(".lightbox__close")) close();
  });
  document.addEventListener("keydown", (e) => {
    if (e.key === "Escape" && box.classList.contains("is-open")) close();
  });
})();
