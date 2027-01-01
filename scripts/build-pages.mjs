/**
 * Site maintenance script.
 *   bun scripts/build-pages.mjs
 *
 * 1. Writes research.html, achievements.html, news.html, blog.html
 * 2. Re-syncs the primary nav, mobile nav and footer links in every page so the
 *    nine documents can never disagree about navigation.
 */
import { readFileSync, writeFileSync, readdirSync } from "node:fs";
import { join } from "node:path";
import { imgTag } from "../lib/img.js";

const PUBLIC = join(import.meta.dir, "..", "public");

const NAV = [
  ["index.html", "Home"],
  ["about.html", "About Us"],
  ["departments.html", "Departments"],
  ["doctors.html", "Our Team"],
  ["research.html", "Research"],
  ["achievements.html", "Achievements &amp; Awards"],
  ["news.html", "News &amp; Events"],
  ["blog.html", "Blog"],
  ["contact.html", "Contact"],
];

const cssHead = `  <link rel="stylesheet" href="css/lqip.css">
  <link rel="stylesheet" href="css/base.css">
  <link rel="stylesheet" href="css/home.css">
  <link rel="stylesheet" href="css/pages.css">
  <link rel="stylesheet" href="css/chat.css">
  <link rel="stylesheet" href="css/responsive.css">`;

const topbar = `  <div class="topbar">
  <div class="wrap topbar-inner">
    <a class="emg" href="tel:1122"><span class="dot" aria-hidden="true"></span> Emergency, 24/7 — call 1122</a>
    <div class="topbar-right">
      <a class="topbar-link" href="tel:+924235459806"><svg class="ico" aria-hidden="true"><use href="assets/icons.svg#i-phone"></use></svg> 042-35459806</a>
      <span class="sep hide-sm" aria-hidden="true"></span>
      <a class="topbar-link hide-sm" href="mailto:info@afh.org.pk"><svg class="ico" aria-hidden="true"><use href="assets/icons.svg#i-doc"></use></svg> info@afh.org.pk</a>
      <span class="sep hide-sm" aria-hidden="true"></span>
      <a class="topbar-link" href="contact.html"><svg class="ico" aria-hidden="true"><use href="assets/icons.svg#i-pin"></use></svg> Raiwind Road, Lahore</a>
    </div>
  </div>
</div>`;

const header = (current) => `${topbar}

<header class="header">
  <div class="wrap header-inner">
    <a class="brand" href="index.html" aria-label="Ali Fatima Hospital — home">
      <img src="assets/afh-logo.webp" alt="Ali Fatima Hospital crest" width="46" height="46">
      <span class="brand-text"><b>Ali Fatima Hospital</b><span>Lahore · Madinah Foundation</span></span>
    </a>
    <nav class="nav" aria-label="Primary">
      <ul class="nav-list">
${NAV.map(([href, label]) => `        <li><a href="${href}"${href === current ? ' aria-current="page"' : ""}>${label}</a></li>`).join("\n")}
      </ul>
    </nav>
    <div class="header-actions">
      <a class="btn btn--ghost btn--icon" href="tel:+924235459806" aria-label="Call the hospital"><svg class="ico" aria-hidden="true"><use href="assets/icons.svg#i-phone"></use></svg></a>
      <a class="btn btn--primary" href="appointments.html">Book an appointment</a>
      <button class="burger" aria-label="Open menu" aria-expanded="false" aria-controls="mobile-nav"><span></span><span></span><span></span></button>
    </div>
  </div>
  <div class="mobile-nav" id="mobile-nav">
    <div class="wrap">
      <ul>
${NAV.map(([href, label]) => `        <li><a href="${href}">${label}</a></li>`).join("\n")}
      </ul>
      <a class="btn btn--primary btn--block" href="appointments.html">Book an appointment</a>
    </div>
  </div>
</header>`;

const footer = `<footer class="footer">
  <div class="wrap">
    <div class="footer-grid">
      <div>
        <div class="footer-brand">
          <img src="assets/afh-logo.webp" alt="" width="58" height="58" loading="lazy">
          <div><b>Ali Fatima Hospital</b><span>Madinah Foundation</span></div>
        </div>
        <p>A 650-bed tertiary-care teaching hospital serving the underprivileged cross-section of Lahore and beyond, under the auspices of the Madinah Foundation.</p>
        <div class="footer-social">
          <a href="https://www.facebook.com/afhpkofficial" aria-label="Facebook" target="_blank" rel="noopener"><svg aria-hidden="true"><use href="assets/icons.svg#i-fb"></use></svg></a>
          <a href="https://www.instagram.com/afhpkofficial" aria-label="Instagram" target="_blank" rel="noopener"><svg aria-hidden="true"><use href="assets/icons.svg#i-ig"></use></svg></a>
          <a href="https://www.youtube.com/@afhpkofficial" aria-label="YouTube" target="_blank" rel="noopener"><svg aria-hidden="true"><use href="assets/icons.svg#i-yt"></use></svg></a>
          <a href="https://www.linkedin.com/company/afhpkofficial" aria-label="LinkedIn" target="_blank" rel="noopener"><svg aria-hidden="true"><use href="assets/icons.svg#i-in"></use></svg></a>
        </div>
      </div>
      <div>
        <h4>Hospital</h4>
        <ul>
          <li><a href="about.html">About Us</a></li>
          <li><a href="index.html#leadership">Leadership</a></li>
          <li><a href="departments.html">Departments</a></li>
          <li><a href="doctors.html">Our Team</a></li>
          <li><a href="research.html">Research</a></li>
          <li><a href="achievements.html">Achievements &amp; Awards</a></li>
          <li><a href="news.html">News &amp; Events</a></li>
          <li><a href="blog.html">Blog</a></li>
        </ul>
      </div>
      <div>
        <h4>Patients</h4>
        <ul>
          <li><a href="appointments.html">Book an appointment</a></li>
          <li><a href="contact.html#reports">Lab reports</a></li>
          <li><a href="contact.html#visiting">Visiting hours</a></li>
          <li><a href="contact.html">Contact &amp; directions</a></li>
          <li><a href="about.html#charity">Free &amp; subsidised care</a></li>
        </ul>
      </div>
      <div>
        <h4>Reach us</h4>
        <div class="contact-line"><svg class="ico" aria-hidden="true"><use href="assets/icons.svg#i-pin"></use></svg><span>Bhobtian Avenue, 9 km Raiwind Road, Lahore, Punjab</span></div>
        <div class="contact-line"><svg class="ico" aria-hidden="true"><use href="assets/icons.svg#i-phone"></use></svg><a href="tel:+924235459806">042-35459806</a></div>
        <div class="contact-line"><svg class="ico" aria-hidden="true"><use href="assets/icons.svg#i-doc"></use></svg><a href="mailto:info@afh.org.pk">info@afh.org.pk</a></div>
        <div class="contact-line"><svg class="ico" aria-hidden="true"><use href="assets/icons.svg#i-clock"></use></svg><span>Open 24 hours, all week</span></div>
      </div>
    </div>
  </div>
  <div class="cert-strip" aria-label="Certifications and licences">
    <div class="cert-track">
      <span>ISO 9001:2015</span><span>Punjab Healthcare Commission</span><span>PMDC</span><span>CPSP</span><span>PNRA</span><span>Pakistan Nursing Council</span><span>PHOTA</span><span>PBTA — A Category</span>
      <span>ISO 9001:2015</span><span>Punjab Healthcare Commission</span><span>PMDC</span><span>CPSP</span><span>PNRA</span><span>Pakistan Nursing Council</span><span>PHOTA</span><span>PBTA — A Category</span>
    </div>
  </div>
  <div class="wrap footer-bottom">
    <span>© <span data-year>2026</span> Ali Fatima Hospital. All rights reserved.</span>
    <span>Certifications as published by AFH. Information on this site is for guidance — it is not medical advice.</span>
  </div>
</footer>

<script src="js/data.js"></script>
<script src="js/site.js"></script>
</body>
</html>`;

const shell = ({ title, desc, current, body }) => `<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>${title}</title>
<meta name="description" content="${desc}">
<meta name="theme-color" content="#850e12">
<link rel="icon" href="assets/afh-logo.webp" type="image/webp">
${cssHead}
</head>
<body>
<a class="skip-link" href="#main">Skip to main content</a>
<div class="progress" aria-hidden="true"></div>

${header(current)}

<main id="main">
${body}
</main>

${footer}`;

const crumbs = (label) => `    <nav class="crumbs" aria-label="Breadcrumb">
      <a href="index.html">Home</a>
      <svg class="ico" aria-hidden="true"><use href="assets/icons.svg#i-arrow"></use></svg>
      <span aria-current="page">${label}</span>
    </nav>`;

const cta = (heading, text, primary = "appointments.html", primaryLabel = "Book an appointment") => `<section style="padding:0 0 clamp(26px,3.2vw,44px)">
  <div class="wrap">
    <div class="cta-band reveal">
      <div><h2>${heading}</h2><p>${text}</p></div>
      <div class="cta-actions">
        <a class="btn btn--light" href="${primary}">${primaryLabel}</a>
        <a class="btn" style="background:rgba(255,255,255,.14);border-color:rgba(255,255,255,.32)" href="tel:+924235459806"><svg class="ico" aria-hidden="true"><use href="assets/icons.svg#i-phone"></use></svg> 042-35459806</a>
      </div>
    </div>
  </div>
</section>`;

/* =====================================================================
   RESEARCH
   ===================================================================== */
const research = shell({
  title: "Research & Innovation — Ali Fatima Hospital Lahore",
  desc: "Research at Ali Fatima Hospital Lahore: the monthly clinicopathological conference, nursing research with Green International University, CPSP training and how to propose a study.",
  current: "research.html",
  body: `<section class="page-hero">
  <div class="wrap">
${crumbs("Research")}
    <span class="eyebrow">Research &amp; innovation</span>
    <h1>Research that starts at the bedside.</h1>
    <p>A teaching hospital generates questions every day. AFH's academic partnership with Abu Umara Medical &amp; Dental College and Green International University exists so those questions become studies, and studies become better care.</p>
  </div>
</section>

<section class="section">
  <div class="wrap grid-2">
    <div class="reveal">
      <span class="eyebrow">Where we are</span>
      <h2>An honest baseline.</h2>
      <p>The hospital's own research page has, until now, published a table structure without entries. Rather than invent a publication list, this page records what is verifiable today — and what the hospital is building next.</p>
      <div class="notice" style="margin-top:20px">
        <svg class="ico" aria-hidden="true"><use href="assets/icons.svg#i-doc"></use></svg>
        <div><b>Research office.</b> Proposals, data requests and collaboration enquiries go to the Medical Superintendent's office — <a href="mailto:info@afh.org.pk">info@afh.org.pk</a> · <a href="tel:+924235459806">042-35459806</a>.</div>
      </div>
    </div>
    <div class="reveal">
      <div class="tile-row" style="grid-template-columns:1fr 1fr">
        <div class="tile"><b>1</b><span>Indexed journal article with AFH affiliation</span></div>
        <div class="tile"><b>Monthly</b><span>Clinicopathological conference series</span></div>
        <div class="tile"><b>CPSP</b><span>Recognised FCPS &amp; MCPS training</span></div>
        <div class="tile"><b>2024</b><span>Nursing research partnership launched</span></div>
      </div>
    </div>
  </div>
</section>

<section class="section section--tint">
  <div class="wrap">
    <div class="section-head reveal">
      <span class="eyebrow">Published work</span>
      <h2>Recorded in the literature.</h2>
    </div>
    <div class="panel reveal" style="background:#fff;border:1px solid var(--line);border-radius:16px;overflow:hidden">
      <div class="table-wrap">
        <table class="data" style="width:100%;border-collapse:collapse;font-size:.9rem">
          <thead>
            <tr>
              <th style="text-align:left;padding:12px 18px;background:#fbf7f4;border-bottom:1px solid var(--line);font-size:.7rem;letter-spacing:.1em;text-transform:uppercase;color:var(--muted)">#</th>
              <th style="text-align:left;padding:12px 18px;background:#fbf7f4;border-bottom:1px solid var(--line);font-size:.7rem;letter-spacing:.1em;text-transform:uppercase;color:var(--muted)">Title</th>
              <th style="text-align:left;padding:12px 18px;background:#fbf7f4;border-bottom:1px solid var(--line);font-size:.7rem;letter-spacing:.1em;text-transform:uppercase;color:var(--muted)">Department</th>
              <th style="text-align:left;padding:12px 18px;background:#fbf7f4;border-bottom:1px solid var(--line);font-size:.7rem;letter-spacing:.1em;text-transform:uppercase;color:var(--muted)">Author</th>
              <th style="text-align:left;padding:12px 18px;background:#fbf7f4;border-bottom:1px solid var(--line);font-size:.7rem;letter-spacing:.1em;text-transform:uppercase;color:var(--muted)">Year</th>
            </tr>
          </thead>
          <tbody>
            <tr>
              <td style="padding:16px 18px;border-bottom:1px solid var(--line)">1</td>
              <td style="padding:16px 18px;border-bottom:1px solid var(--line)"><b>Knowledge of breast self-examination among nursing students</b><br><span style="color:var(--muted);font-size:.82rem">Indexed nursing-research article; affiliation recorded as School of Nursing, Ali Fatima Teaching Hospital, Green International University, Lahore.</span></td>
              <td style="padding:16px 18px;border-bottom:1px solid var(--line)">Nursing / Community Health</td>
              <td style="padding:16px 18px;border-bottom:1px solid var(--line)">T. Batool</td>
              <td style="padding:16px 18px;border-bottom:1px solid var(--line)">2026</td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
    <p style="font-size:.82rem;color:var(--muted);margin-top:14px">Departments can submit publications for listing through the research office. Entries are added only after the citation is verified.</p>
  </div>
</section>

<section class="section">
  <div class="wrap feature">
    <div class="reveal">
      <span class="eyebrow">Clinical governance</span>
      <h2>The monthly clinicopathological conference.</h2>
      <p class="lede">Cases are presented, imaging and histopathology are reviewed together, and outcomes are discussed with the consultants who made the decisions. The series is published on the hospital's own channel — a public record of clinical self-review.</p>
      <ul class="feature-list">
        <li><span class="f-ico"><svg class="ico" aria-hidden="true"><use href="assets/icons.svg#i-check"></use></svg></span><div><b>Multidisciplinary attendance.</b> Medicine, surgery, radiology and laboratory staff in one room.</div></li>
        <li><span class="f-ico"><svg class="ico" aria-hidden="true"><use href="assets/icons.svg#i-check"></use></svg></span><div><b>Trainee-led presentations.</b> FCPS and MCPS trainees present under consultant supervision.</div></li>
        <li><span class="f-ico"><svg class="ico" aria-hidden="true"><use href="assets/icons.svg#i-check"></use></svg></span><div><b>Learning that reaches patients.</b> Findings feed directly into departmental protocol review.</div></li>
      </ul>
      <a class="btn btn--ghost" href="https://www.youtube.com/@afhpkofficial" target="_blank" rel="noopener">Watch on the hospital channel <svg class="ico" aria-hidden="true"><use href="assets/icons.svg#i-arrow"></use></svg></a>
    </div>
          <div class="feature-media reveal-img">
      <div class="shot">${imgTag("consult", { alt: "Clinicians reviewing a case together", sizes: "(max-width: 960px) 100vw, 46vw" })}</div>
      <div class="pill-stat"><b>FCPS</b><span>CPSP-recognised training</span></div>
    </div>
  </div>
</section>

<section class="section section--tint">
  <div class="wrap">
    <div class="section-head reveal">
      <span class="eyebrow">Partnerships</span>
      <h2>Who we research with.</h2>
      <p>Academic supervision, ethics review and data access run through the hospital's teaching affiliations.</p>
    </div>
    <div class="dept-grid">
      <article class="dept-card reveal">
        <span class="s-ico"><svg class="ico" aria-hidden="true"><use href="assets/icons.svg#i-lab"></use></svg></span>
        <div><b>Abu Umara Medical &amp; Dental College</b><p>AFH is AUMDC's attached teaching hospital — undergraduate clinical rotations and faculty supervision.</p></div>
      </article>
      <article class="dept-card reveal">
        <span class="s-ico"><svg class="ico" aria-hidden="true"><use href="assets/icons.svg#i-user"></use></svg></span>
        <div><b>Green International University</b><p>The School of Nursing's collaborative programme with AFH, launched May 2024, covers clinical and research competencies.</p></div>
      </article>
      <article class="dept-card reveal">
        <span class="s-ico"><svg class="ico" aria-hidden="true"><use href="assets/icons.svg#i-star"></use></svg></span>
        <div><b>CPSP</b><p>Recognised for FCPS and MCPS postgraduate training across medicine and surgery disciplines.</p></div>
      </article>
    </div>
  </div>
</section>

${cta("Have a study in mind?", "Talk to the research office before you collect data — we will connect you with the right department and supervisor.")}

<script>document.addEventListener("DOMContentLoaded",function(){document.querySelectorAll(".reveal,.reveal-img").forEach(function(el){el.classList.add("is-in")})});</script>`,
});

/* =====================================================================
   ACHIEVEMENTS & AWARDS
   ===================================================================== */
const certCards = [
  ["ISO 9001:2015", "Quality management system, certified.", "i-shield"],
  ["Punjab Healthcare Commission", "Licensed healthcare establishment.", "i-check"],
  ["PMDC", "Pakistan Medical &amp; Dental Council — recognised.", "i-stethoscope"],
  ["CPSP", "Recognised for FCPS and MCPS training.", "i-star"],
  ["PNRA", "Licensed for radiation services.", "i-scan"],
  ["Pakistan Nursing Council", "Recognised nursing practice and education.", "i-user"],
  ["PHOTA", "Licensed for organ transplant activity.", "i-heart"],
  ["PBTA — “A” Category", "Blood transfusion services, highest category.", "i-drop"],
].map(([name, note, icon]) => `      <article class="cert-card reveal">
        <span class="c-ico"><svg class="ico" aria-hidden="true"><use href="assets/icons.svg#${icon}"></use></svg></span>
        <div><b>${name}</b><small>${note}</small></div>
      </article>`).join("\n");

const achievements = shell({
  title: "Achievements & Awards — Ali Fatima Hospital Lahore",
  desc: "The recognition record of Ali Fatima Hospital: ISO 9001:2015, PHC, PMDC, CPSP, PNRA, PNC, PHOTA and PBTA licences, clinical milestones and the Lifetime Achievement Award of its Patron in Chief.",
  current: "achievements.html",
  body: `<section class="page-hero">
  <div class="wrap">
${crumbs("Achievements & Awards")}
    <span class="eyebrow">Recognition</span>
    <h1>What the record actually says.</h1>
    <p>Licences, certifications, clinical firsts and honours — each one traceable to the hospital's own publications or an official record, with no embellishment.</p>
  </div>
</section>

<section class="section">
  <div class="wrap">
    <div class="section-head reveal">
      <span class="eyebrow">Certifications</span>
      <h2>Eight regulatory bodies.</h2>
      <p>Published on the hospital homepage and repeated in the Medical Superintendent's message. Licence numbers and validity dates are available from the administration office on request.</p>
    </div>
    <div class="cert-grid">
${certCards}
    </div>
  </div>
</section>

<section class="section section--dark" style="padding-block:clamp(48px,6vw,80px)">
  <div class="wrap">
    <div class="section-head reveal" style="max-width:640px">
      <span class="eyebrow">Scale of service</span>
      <h2>A year in numbers.</h2>
      <p style="color:#c9a9a2">2021, as published by the Madinah Foundation — the most recent patient-volume figures in the public record.</p>
    </div>
    <div class="stat-band reveal">
      <div><b><span data-count="153000">153,000</span><em>+</em></b><span>Outpatient visits</span></div>
      <div><b><span data-count="10000">10,000</span></b><span>Admissions</span></div>
      <div><b><span data-count="3200">3,200</span></b><span>Operations &amp; procedures</span></div>
      <div><b><span data-count="1100">1,100</span><em>+</em></b><span>Outpatients daily</span></div>
    </div>
  </div>
</section>

<section class="section">
  <div class="wrap feature">
    <div class="reveal">
      <span class="eyebrow">Award</span>
      <h2>Lifetime Achievement Award, 2025.</h2>
      <p class="lede">Mian Muhammad Hanif (SI), Patron in Chief of Ali Fatima Hospital and Patron-in-Chief of the Madinah Foundation, was honoured with a Lifetime Achievement Award by The University of Faisalabad on 8 August 2025.</p>
      <p>The same philanthropic record runs through the foundation's projects: The University of Faisalabad, Green International University, Madinah Teaching Hospital, nationwide eye camps, scholarships, disaster relief and clean-water programmes.</p>
      <a class="btn btn--ghost" href="index.html#leadership">Read the leadership messages <svg class="ico" aria-hidden="true"><use href="assets/icons.svg#i-arrow"></use></svg></a>
    </div>
    <div class="reveal">
      <div class="visit-card" style="background:var(--blush);border-color:var(--crimson-200)">
        <span class="chip">The University of Faisalabad · 08 Aug 2025</span>
        <h3 style="margin:16px 0 10px">“Honoured with Lifetime Achievement Award”</h3>
        <p style="font-size:.92rem;color:var(--ink-soft)">Awarded to Mian Muhammad Hanif (SI), Patron-in-Chief, Madinah Foundation — the parent organisation of Ali Fatima Hospital.</p>
      </div>
    </div>
  </div>
</section>

<section class="section section--tint">
  <div class="wrap feature feature--flip">
    <div class="feature-media reveal-img">
      <div class="shot">${imgTag("ot", { alt: "A surgical team operating in one of the modular theatres", sizes: "(max-width: 960px) 100vw, 46vw" })}</div>
      <div class="pill-stat"><b>13</b><span>modular theatres</span></div>
    </div>
    <div class="reveal">
      <span class="eyebrow">Clinical firsts</span>
      <h2>Milestones, in order.</h2>
      <div class="timeline" style="margin-top:22px">
        <div class="timeline-item"><time>2022</time><b>Free physical therapy camp</b><p>Run with GIU's Department of Physical Therapy for the surrounding community.</p></div>
        <div class="timeline-item"><time>13 Nov 2023</time><b>Neurosurgery department established</b><p>Outpatient and surgical services begin at Raiwind Road.</p></div>
        <div class="timeline-item"><time>15 Nov 2023</time><b>World Radiology Day seminar</b><p>The Medical Superintendent speaks at Green International University.</p></div>
        <div class="timeline-item"><time>2023</time><b>First kidney transplant</b><p>Documented by the hospital, consistent with PHOTA transplant licensing.</p></div>
        <div class="timeline-item"><time>15 May 2024</time><b>Nursing research partnership</b><p>GIU School of Nursing and AFH launch a joint clinical and research programme.</p></div>
        <div class="timeline-item"><time>2024–25</time><b>Pakistan Medical Commission visit</b><p>Regulatory review of the teaching hospital, recorded by the hospital.</p></div>
      </div>
    </div>
  </div>
</section>

${cta("See the care behind the record.", "Book a consultation, or visit the hospital any hour of any day.")}

<script>document.addEventListener("DOMContentLoaded",function(){document.querySelectorAll(".reveal,.reveal-img").forEach(function(el){el.classList.add("is-in")})});</script>`,
});

/* =====================================================================
   NEWS & EVENTS
   ===================================================================== */
const newsItems = [
  ["Community", "World Dialysis Day at AFH", "The dialysis unit and its team were featured in a 92HD News package on access to kidney care.", "nursing"],
  ["Awareness", "Breast cancer awareness seminar", "A hospital-wide seminar on early detection and self-examination, covered by regional news media.", "charity-faces"],
  ["Clinical", "Neurosurgery: the first year", "The department marked its first year of outpatient and surgical service in Lahore.", "ot"],
  ["Media", "World AIDS Day seminar", "A 92HD News media package recorded the hospital's awareness session on HIV testing and stigma.", "cpr"],
  ["Public health", "Dengue awareness drive", "Seasonal campaign on vector control and warning signs, produced by the hospital's own team.", "er"],
  ["Academics", "Nursing competencies workshop", "Green International University's School of Nursing held its research workshop with AFH's nursing leadership.", "peds"],
].map(([tag, title, text, img]) => `      <article class="news-card reveal">
        <div class="n-img">${imgTag(img, { alt: title, sizes: "(max-width: 620px) 100vw, (max-width: 1000px) 50vw, 32vw" })}</div>
        <div class="n-body">
          <span class="n-meta">${tag}</span>
          <h3>${title}</h3>
          <p>${text}</p>
          <a class="link-arrow" href="achievements.html">See the milestone <svg class="ico" aria-hidden="true"><use href="assets/icons.svg#i-arrow"></use></svg></a>
        </div>
      </article>`).join("\n");

const news = shell({
  title: "News & Events — Ali Fatima Hospital Lahore",
  desc: "News, awareness campaigns and events at Ali Fatima Hospital Lahore: dialysis day, breast cancer awareness, dengue drive, neurosurgery launch and academic workshops.",
  current: "news.html",
  body: `<section class="page-hero">
  <div class="wrap">
${crumbs("News & Events")}
    <span class="eyebrow">News &amp; events</span>
    <h1>What the hospital is doing, and where.</h1>
    <p>Clinics, camps, seminars and media coverage — the public record of a hospital that spends as much time in the community as it does in theatre.</p>
  </div>
</section>

<section class="section">
  <div class="wrap">
    <div class="news-grid" style="grid-template-columns:repeat(3,1fr)">${newsItems}</div>
  </div>
</section>

<section class="section section--tint">
  <div class="wrap">
    <div class="section-head reveal">
      <span class="eyebrow">Recurring programmes</span>
      <h2>Not one-off events.</h2>
    </div>
    <div class="tile-row">
      <article class="tile reveal"><h3>Monthly clinicopathological conference</h3><p style="font-size:.9rem;color:var(--muted);margin:0">Case review across medicine, surgery, radiology and laboratory — published on the hospital channel.</p></article>
      <article class="tile reveal"><h3>Community camps</h3><p style="font-size:.9rem;color:var(--muted);margin:0">Free physical therapy and screening camps with GIU's allied-health departments.</p></article>
      <article class="tile reveal"><h3>Awareness calendar</h3><p style="font-size:.9rem;color:var(--muted);margin:0">Dialysis Day, World AIDS Day, breast cancer and dengue campaigns, each with media coverage.</p></article>
    </div>
    <div class="notice" style="margin-top:24px">
      <svg class="ico" aria-hidden="true"><use href="assets/icons.svg#i-yt"></use></svg>
      <div><b>Watch the coverage.</b> The hospital publishes department films, awareness packages and the Medical Superintendent's briefings on <a href="https://www.youtube.com/@afhpkofficial" target="_blank" rel="noopener">YouTube (@afhpkofficial)</a>.</div>
    </div>
  </div>
</section>

${cta("Come to the next one.", "Ask the front desk about upcoming camps and awareness sessions, or book an appointment today.")}

<script>document.addEventListener("DOMContentLoaded",function(){document.querySelectorAll(".reveal,.reveal-img").forEach(function(el){el.classList.add("is-in")})});</script>`,
});

/* =====================================================================
   BLOG / HEALTH LIBRARY
   ===================================================================== */
const posts = [
  ["kidney-health", "Kidney health", "Five signs worth asking about", "Kidneys rarely complain loudly. Swelling in the feet, foamy urine, unusual fatigue, rising blood pressure and a change in how often you pass urine are all reasons to ask a doctor for a simple blood and urine test — especially if you have diabetes or a family history of kidney disease."],
  ["breast-awareness", "Breast awareness", "Know what is normal for you", "Breast self-awareness means noticing change: a new lump, skin dimpling, a nipple that turns inward, or discharge. Most changes are not cancer, but any new change deserves an examination. There is no wrong time to ask for one, and no age at which you should stop checking."],
  ["dengue", "Seasonal health", "Dengue: what to watch for", "Dengue is spread by the Aedes mosquito, which breeds in clean standing water — tyres, plant pots, roof tanks. Clear standing water weekly. Fever with severe body aches, a rash, or bleeding gums needs medical review the same day, particularly in children."],
  ["chest-pain", "Emergency care", "Chest pain is not a waiting room symptom", "Chest pain, pressure or heaviness — especially with sweating, breathlessness, nausea or pain spreading to the arm or jaw — is an emergency. Do not drive yourself and do not wait to see whether it passes. Go to the nearest emergency department or call 1122."],
  ["surgery-prep", "Before surgery", "Preparing for an operation", "Bring your CNIC, previous reports and a written list of every medicine you take, including herbal remedies. Ask three questions before you sign: what exactly is being done, what the recovery will look like, and what warning signs should bring you back."],
  ["visiting", "Hospital visits", "How to visit someone in hospital", "Keep visits short, keep them quiet, and stay home if you have a cough or fever — especially around newborns and ICU patients. Wash your hands on the way in and on the way out. Ask the nursing desk before bringing children or food."],
];

const blog = shell({
  title: "Blog & Health Library — Ali Fatima Hospital Lahore",
  desc: "Plain-language health awareness from the team at Ali Fatima Hospital Lahore: kidney health, breast awareness, dengue, chest pain, preparing for surgery and visiting a patient.",
  current: "blog.html",
  body: `<section class="page-hero">
  <div class="wrap">
${crumbs("Blog")}
    <span class="eyebrow">Health library</span>
    <h1>Plain language, from people who see it daily.</h1>
    <p>Short, honest awareness pieces written for patients and families — not a substitute for a consultation, but a better starting point for one.</p>
  </div>
</section>

<section class="section">
  <div class="wrap">
    <div class="news-grid" style="grid-template-columns:repeat(3,1fr)">
${posts.map(([slug, tag, title, text]) => `      <a class="news-card reveal" href="#${slug}" style="text-decoration:none">
        <div class="n-body">
          <span class="n-meta">${tag}</span>
          <h3>${title}</h3>
          <p>${text.slice(0, 116)}…</p>
          <span class="link-arrow" style="margin-top:auto;padding-top:8px;font-size:.83rem">Read <svg class="ico" aria-hidden="true"><use href="assets/icons.svg#i-arrow"></use></svg></span>
        </div>
      </a>`).join("\n")}
    </div>
    <p style="font-size:.8rem;color:var(--muted);margin-top:20px">General awareness only. For advice about your own health, book an appointment or call <a href="tel:+924235459806">042-35459806</a>.</p>
  </div>
</section>

<section class="section section--tint">
  <div class="wrap">
    <div class="section-head reveal">
      <span class="eyebrow">Read</span>
      <h2>All articles.</h2>
    </div>
    <div class="prose" style="max-width:760px">
${posts.map(([slug, tag, title, text]) => `      <article id="${slug}" style="margin-bottom:38px">
        <span class="eyebrow" style="margin-bottom:8px">${tag}</span>
        <h3 style="font-size:1.35rem">${title}</h3>
        <p>${text}</p>
      </article>`).join("\n")}
      <div class="notice">
        <svg class="ico" aria-hidden="true"><use href="assets/icons.svg#i-alert"></use></svg>
        <div><b>This is not medical advice.</b> It is general awareness written to help you ask better questions. If a symptom is severe or sudden, come to the Emergency Department — open 24 hours — or call 1122.</div>
      </div>
    </div>
  </div>
</section>

${cta("Have a question the article did not answer?", "Ask Fatima Care AI, or speak to our team directly.")}

<script>document.addEventListener("DOMContentLoaded",function(){document.querySelectorAll(".reveal,.reveal-img").forEach(function(el){el.classList.add("is-in")})});</script>`,
});

/* ---------------- write the four new pages ---------------- */
const pages = { "research.html": research, "achievements.html": achievements, "news.html": news, "blog.html": blog };
for (const [file, html] of Object.entries(pages)) {
  writeFileSync(join(PUBLIC, file), html, "utf8");
  console.log(`✓ wrote ${file}`);
}

/* ---------------- re-sync nav + footer on existing pages ---------------- */
const navBlock = (current) => `<nav class="nav" aria-label="Primary">
      <ul class="nav-list">
${NAV.map(([href, label]) => `        <li><a href="${href}"${href === current ? ' aria-current="page"' : ""}>${label}</a></li>`).join("\n")}
      </ul>
    </nav>`;

const HEADER_ACTIONS = `<div class="header-actions">
      <a class="btn btn--ghost btn--icon" href="tel:+924235459806" aria-label="Call the hospital"><svg class="ico" aria-hidden="true"><use href="assets/icons.svg#i-phone"></use></svg></a>
      <a class="btn btn--primary" href="appointments.html">Book an appointment</a>
      <button class="burger" aria-label="Open menu" aria-expanded="false" aria-controls="mobile-nav"><span></span><span></span><span></span></button>
    </div>`;

const mobileBlock = `  <div class="mobile-nav" id="mobile-nav">
    <div class="wrap">
      <ul>
${NAV.map(([href, label]) => `        <li><a href="${href}">${label}</a></li>`).join("\n")}
      </ul>
      <a class="btn btn--primary btn--block" href="appointments.html">Book an appointment</a>
    </div>
  </div>`;

const footerHospitalColumn = `<h4>Hospital</h4>
        <ul>
          <li><a href="about.html">About Us</a></li>
          <li><a href="index.html#leadership">Leadership</a></li>
          <li><a href="departments.html">Departments</a></li>
          <li><a href="doctors.html">Our Team</a></li>
          <li><a href="research.html">Research</a></li>
          <li><a href="achievements.html">Achievements &amp; Awards</a></li>
          <li><a href="news.html">News &amp; Events</a></li>
          <li><a href="blog.html">Blog</a></li>
        </ul>`;

/* a photograph per inner page so the hero's right column is never empty */
const HERO_MEDIA = {
  "about.html": ["consult", "Clinicians reviewing a patient's imaging together"],
  "departments.html": ["ot", "A surgical team operating in one of the modular theatres"],
  "doctors.html": ["ward-rounds", "A consultant-led ward round"],
  "research.html": ["mri", "The MRI suite at Ali Fatima Hospital"],
  "achievements.html": ["recognition", "Ali Fatima Hospital receiving a recognition award"],
  "news.html": ["charity-faces", "A doctor examining a patient at a free community medical camp"],
  "blog.html": ["peds", "A doctor examining a young patient"],
  "contact.html": ["exterior-crop", "The Ali Fatima Hospital block and main entrance on Raiwind Road"],
  "appointments.html": ["lab-tech", "A laboratory technologist operating a centrifuge"],
};

const files = readdirSync(PUBLIC).filter((f) => f.endsWith(".html") && !["admin.html", "404.html"].includes(f));
let touched = 0;
for (const file of files) {
  let html = readFileSync(join(PUBLIC, file), "utf8");
  const before = html;
  html = html.replace(/<nav class="nav" aria-label="Primary">[\s\S]*?<\/nav>/, navBlock(file));
  html = html.replace(/<div class="header-actions">[\s\S]*?<\/div>/, HEADER_ACTIONS);
  html = html.replace(/ {2}<div class="mobile-nav" id="mobile-nav">[\s\S]*?\n  <\/div>\n<\/header>/, `${mobileBlock}\n</header>`);
  html = html.replace(/<h4>Hospital<\/h4>\s*<ul>[\s\S]*?<\/ul>/, footerHospitalColumn);

  const media = HERO_MEDIA[file];
  if (media) {
    const figure = `<figure class="ph-media reveal-img">\n      ${imgTag(media[0], { alt: media[1], sizes: "(max-width: 960px) 100vw, 46vw" })}\n    </figure>`;
    html = html.replace(/<section class="page-hero">([\s\S]*?)<\/section>/, (block, inner) => {
      // strip any existing photo first, so re-running never duplicates it
      let body = inner.replace(/\s*<figure class="ph-media[\s\S]*?<\/figure>/g, "");
      if (!body.includes("ph-grid")) body = body.replace('<div class="wrap">', '<div class="wrap ph-grid">');
      if (!body.includes('class="ph-copy"')) {
        // one grid row: copy in column 1, photo in column 2 (no spanned empty rows)
        body = body.replace(/<div class="wrap ph-grid">\s*([\s\S]*?)\s*<\/div>\s*$/, (m, copy) => `\n    <div class="wrap ph-grid">\n      <div class="ph-copy">\n${copy}\n      </div>\n      ${figure}\n    </div>\n  `);
        return `<section class="page-hero">${body}</section>`;
      }
      body = body.replace(/\s*<\/div>\s*$/, `\n    ${figure}\n  </div>\n  `);
      return `<section class="page-hero">${body}</section>`;
    });
  }
  if (html !== before) {
    writeFileSync(join(PUBLIC, file), html, "utf8");
    touched++;
  }
}
console.log(`✓ re-synced navigation on ${touched} existing page(s)`);
