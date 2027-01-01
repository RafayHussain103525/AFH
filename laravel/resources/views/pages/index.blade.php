@extends('layouts.app')

@section('title', "Ali Fatima Hospital Lahore — 650-Bed Tertiary Care & Teaching Hospital")
@section('description', "Ali Fatima Hospital (AFH) is a 650-bed tertiary-care teaching hospital on Raiwind Road, Lahore. 24/7 emergency, 13 modular theatres, 1.5T MRI, 128-slice CT, dialysis and free care for the underprivileged.")
@section('head')
<meta property="og:title" content="Ali Fatima Hospital, Lahore — Your Trusted Partner in Healthcare Excellence">
<meta property="og:description" content="650 beds, 24/7 emergency, 13 modular theatres and care for every section of society on Raiwind Road, Lahore.">
<meta property="og:type" content="website">
<meta property="og:image" content="/assets/og.png">
@verbatim
<script type="application/ld+json">
{
  "@context": "https://schema.org",
  "@type": "Hospital",
  "name": "Ali Fatima Hospital",
  "alternateName": "Ali Fatima Teaching Hospital",
  "slogan": "Your Trusted Partner in Healthcare Excellence",
  "description": "650-bed tertiary-care teaching hospital and attached teaching hospital of Abu Umara Medical & Dental College, a constituent college of Green International University.",
  "telephone": "+924235459806",
  "email": "info@afh.org.pk",
  "address": {
    "@type": "PostalAddress",
    "streetAddress": "Bhobtian Avenue, 9 km Raiwind Road, Bhobtian Chowk",
    "addressLocality": "Lahore",
    "addressRegion": "Punjab",
    "addressCountry": "PK"
  },
  "openingHoursSpecification": {
    "@type": "OpeningHoursSpecification",
    "dayOfWeek": ["Monday","Tuesday","Wednesday","Thursday","Friday","Saturday","Sunday"],
    "opens": "00:00",
    "closes": "23:59"
  },
  "availableService": [
    {"@type":"MedicalClinic","name":"Emergency Department"},
    {"@type":"MedicalClinic","name":"Cardiology"},
    {"@type":"MedicalClinic","name":"Neurosurgery"},
    {"@type":"MedicalClinic","name":"Nephrology & Dialysis"}
  ]
}
</script>
@endverbatim
@verbatim
<script type="application/ld+json">
{
  "@context": "https://schema.org",
  "@type": "FAQPage",
  "mainEntity": [
    {"@type":"Question","name":"Is Ali Fatima Hospital open 24 hours?","acceptedAnswer":{"@type":"Answer","text":"Yes. The hospital and its emergency department are open 24 hours a day, seven days a week. Call 042-35459806."}},
    {"@type":"Question","name":"Does Ali Fatima Hospital treat patients who cannot pay?","acceptedAnswer":{"@type":"Answer","text":"AFH runs under the Madinah Foundation as a charitable institution and states that it provides free medical and health services to the underprivileged, including consultation, investigations, treatment, medicines, surgery and hospitalisation."}},
    {"@type":"Question","name":"Where is Ali Fatima Hospital located?","acceptedAnswer":{"@type":"Answer","text":"Bhobtian Avenue, 9 km Raiwind Road, Bhobtian Chowk, Lahore, Punjab, Pakistan."}}
  ]
}
</script>
@endverbatim
@endsection
@section('body_attrs', "")

@section('content')
<main id="main">
<!-- ============ hero ============ -->
<section class="hero">
  <figure class="hero-banner" id="hero-slides">
    <x-media slug="hospital-hero" class="slide slide--front is-active" sizes="100vw" alt="Ali Fatima Hospital, Raiwind Road, Lahore — the front elevation and lawn" decoding="async" fetchpriority="high" />
    <x-media slug="ot" class="slide" sizes="100vw" alt="A surgical team operating in one of the modular theatres" decoding="async" loading="lazy" />
    <x-media slug="er" class="slide" sizes="100vw" alt="The emergency entrance at Ali Fatima Hospital" decoding="async" loading="lazy" />    
    <x-media slug="mri" class="slide" sizes="100vw" alt="The MRI suite at Ali Fatima Hospital" decoding="async" loading="lazy" />        
    <x-media slug="consult" class="slide" sizes="100vw" alt="Clinicians reviewing a patient&#x27;s imaging together" decoding="async" loading="lazy" />
    <span class="hero-crest" aria-hidden="true"><img src="/assets/afh-logo.webp" alt="" width="72" height="72"></span>
    <div class="slide-dots" role="tablist" aria-label="Hospital photographs">
      <button type="button" role="tab" class="is-active" aria-selected="true" aria-label="The hospital"></button>
      <button type="button" role="tab" class="" aria-selected="false" aria-label="Operating theatre"></button>
      <button type="button" role="tab" class="" aria-selected="false" aria-label="Emergency entrance"></button>
      <button type="button" role="tab" class="" aria-selected="false" aria-label="MRI suite"></button>
      <button type="button" role="tab" class="" aria-selected="false" aria-label="Clinical review"></button>
    </div>
  </figure>

  <div class="wrap hero-body">
    <div class="hero-copy">
      <span class="eyebrow">{{ \App\Features\Content\Models\Content::get('home.hero.eyebrow') }}</span>
      <h1>{!! \App\Features\Content\Models\Content::get('home.hero.title') !!}</h1>
      <p class="hero-lede">{!! \App\Features\Content\Models\Content::get('home.hero.lede') !!}</p>

      <div class="hero-badges">
        <span class="chip"><svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-shield"></use></svg> ISO 9001:2015</span>
        <span class="chip"><svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-check"></use></svg> PHC licensed</span>
        <span class="chip"><svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-clock"></use></svg> Open 24/7</span>
      </div>

      <div style="position:relative">
        <form class="search-shell" role="search" onsubmit="return false">
          <svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-search"></use></svg>
          <label class="sr-only" for="site-search">Find a doctor, department or service</label>
          <input id="site-search" type="search" placeholder="Find a doctor, department or service…" autocomplete="off">
          <button class="btn btn--primary" type="submit"><span>Search</span><svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-arrow"></use></svg></button>
        </form>
        <div class="search-results" id="search-results" role="listbox" aria-label="Search results"></div>
      </div>

    </div>

    <aside class="hero-side">
      <div class="hero-emg">
        <span class="pulse" aria-hidden="true"><svg class="ico"><use href="/assets/icons.svg?v=2#i-alert"></use></svg></span>
        <div><b>Emergency open now — 24 hours, every day</b><span>Neonatal, surgical &amp; medical intensive care on site</span></div>
      </div>
      <div class="hero-stats">
        <div class="hero-stat"><b data-count="650" data-decimals="0">650</b><span>beds, tertiary care</span></div>
        <div class="hero-stat"><b data-count="13" data-decimals="0">13</b><span>modular theatres</span></div>
        <div class="hero-stat"><b>1,100+</b><span>patients a day</span></div>
        <div class="hero-stat"><b>3</b><span>dedicated ICUs</span></div>
      </div>
    </aside>
  </div>
</section>

<!-- ============ quick actions ============ -->
<section class="quick" aria-label="Quick actions">
  <div class="wrap quick-grid">
    <a class="quick-card" href="appointments.html">
      <span class="q-ico"><svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-calendar"></use></svg></span>
      <div><b>Book an appointment</b><small>Request an OPD slot in a minute</small></div>
    </a>
    <a class="quick-card" href="doctors.html">
      <span class="q-ico"><svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-stethoscope"></use></svg></span>
      <div><b>Find a doctor</b><small>Search by name or speciality</small></div>
    </a>
    <a class="quick-card" href="contact.html#reports">
      <span class="q-ico"><svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-file"></use></svg></span>
      <div><b>Lab reports</b><small>Collect from the diagnostic desk</small></div>
    </a>
    <a class="quick-card" href="contact.html">
      <span class="q-ico"><svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-pin"></use></svg></span>
      <div><b>Visiting &amp; directions</b><small>Hours, address and how to reach us</small></div>
    </a>
  </div>
</section>

<!-- ============ specialities ============ -->
<section class="section" id="specialities">
  <div class="wrap">
    <div class="section-head reveal">
      <span class="eyebrow">Specialities</span>
      <h2>Fifteen disciplines, one roof.</h2>
      <p>From a first consultation in general medicine to neurosurgery and transplant-capable urology — the hospital is built so a family does not have to travel across the city for a second opinion.</p>
    </div>
    <div class="spec-grid" id="spec-grid"></div>
    <div class="spec-foot reveal">
      <a class="btn btn--ghost" href="departments.html">All departments &amp; units <svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-arrow"></use></svg></a>
      <p>Not sure which department you need? Call <a href="tel:+924235459806">042-35459806</a> — our team will point you to the right OPD.</p>
    </div>
  </div>
</section>

<!-- ============ triage ============ -->
<section class="section section--sand" id="triage">
  <div class="wrap">
    <div class="section-head section-head--center reveal">
      <span class="eyebrow">Start here</span>
      <h2>Not sure where to go for care?</h2>
      <p>Three doors, three different journeys. Choose the one that matches how urgent your need is.</p>
    </div>
    <div class="triage-grid">
      <article class="triage-card triage-card--urgent reveal">
        <span class="triage-ico"><svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-alert"></use></svg></span>
        <h3>It is urgent</h3>
        <p>Chest pain, breathing difficulty, stroke signs, severe bleeding, labour, or a very sick infant. Come straight to the Emergency Department — no appointment needed.</p>
        <div class="triage-meta">Open 24/7 · <a href="tel:1122" style="color:#fff;text-decoration:underline">Call 1122</a></div>
      </article>
      <article class="triage-card reveal">
        <span class="triage-ico"><svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-calendar"></use></svg></span>
        <h3>I need a consultation</h3>
        <p>Book an OPD appointment with the department that fits your concern, or ask for a consultant by name if you already know who you need to see.</p>
        <div class="triage-meta"><a href="appointments.html">Request an appointment →</a></div>
      </article>
      <article class="triage-card reveal">
        <span class="triage-ico"><svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-chat"></use></svg></span>
        <h3>I have a question</h3>
        <p>Ask Fatima Care AI about departments, visiting, reports or how to reach us. It answers only from the hospital's own records — and hands you to a human when it should.</p>
        <div class="triage-meta"><a href="#" data-open-chat>Open the assistant →</a></div>
      </article>
    </div>
  </div>
</section>

<!-- ============ facilities ============ -->
<section class="section section--tint">
  <div class="wrap feature">
    <div class="feature-media reveal-img">
      <div class="shot">
        <x-media slug="cpr" sizes="(max-width: 960px) 100vw, 46vw" alt="A modular operating theatre at Ali Fatima Hospital, prepared for surgery" decoding="async" loading="lazy" />
      </div>
      <div class="pill-stat"><b>13</b><span>modular theatres</span></div>
    </div>
    <div class="reveal">
      <span class="eyebrow">Capacity</span>
      <h2>Built for the cases other hospitals send away.</h2>
      <p class="lede">AFH is described by its Medical Superintendent as a referral centre for complex cases — serving not only the immediate community but patients from across the region.</p>
      <ul class="feature-list">
        <li><span class="f-ico"><svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-scan"></use></svg></span><div><b>1.5T MRI, 128-slice CT, angiography.</b> Ultrasound and Doppler alongside a full radiology suite, licensed by PNRA.</div></li>
        <li><span class="f-ico"><svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-heart"></use></svg></span><div><b>Three intensive care units.</b> Separate neonatal, surgical and medical ICUs with 24/7 nursing cover.</div></li>
        <li><span class="f-ico"><svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-drop"></use></svg></span><div><b>Dialysis under nephrology.</b> A dedicated dialysis unit, plus a blood bank licensed at PBTA “A” category.</div></li>
        <li><span class="f-ico"><svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-lab"></use></svg></span><div><b>On-site medical laboratory.</b> Diagnostics and monitoring without sending samples across the city.</div></li>
      </ul>
      <a class="btn btn--primary" href="departments.html">Explore departments <svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-arrow"></use></svg></a>
    </div>
  </div>
</section>

<!-- ============ stat band ============ -->
<section class="section section--dark" style="padding-block:clamp(34px,4.2vw,56px)">
  <div class="wrap">
    <div class="section-head reveal" style="max-width:640px">
      <span class="eyebrow">One year at AFH</span>
      <h2>What a year of service looks like.</h2>
      <p style="color:#c9a9a2">Figures as published by the Madinah Foundation for 2021 — the most recent patient-volume statistics in the public record.</p>
    </div>
    <div class="stat-band reveal">
      <div class="stat">
        <span class="stat-ico" aria-hidden="true"><svg class="ico"><use href="/assets/icons.svg?v=2#i-stethoscope"></use></svg></span>
        <div class="stat-body">
          <b><span data-count="153000">153,000</span><em>+</em></b>
          <strong>Outpatient visits</strong>
          <span class="stat-note">Walk-in and referred consultations across fifteen disciplines.</span>
        </div>
      </div>
      <div class="stat">
        <span class="stat-ico" aria-hidden="true"><svg class="ico"><use href="/assets/icons.svg?v=2#i-bed"></use></svg></span>
        <div class="stat-body">
          <b><span data-count="10000">10,000</span></b>
          <strong>Admissions</strong>
          <span class="stat-note">Patients admitted for surgery, medicine and intensive care.</span>
        </div>
      </div>
      <div class="stat">
        <span class="stat-ico" aria-hidden="true"><svg class="ico"><use href="/assets/icons.svg?v=2#i-cross"></use></svg></span>
        <div class="stat-body">
          <b><span data-count="3200">3,200</span></b>
          <strong>Operations &amp; procedures</strong>
          <span class="stat-note">Major and minor surgery across thirteen modular theatres.</span>
        </div>
      </div>
      <div class="stat">
        <span class="stat-ico" aria-hidden="true"><svg class="ico"><use href="/assets/icons.svg?v=2#i-pulse"></use></svg></span>
        <div class="stat-body">
          <b><span data-count="1100">1,100</span><em>+</em></b>
          <strong>Outpatients every day</strong>
          <span class="stat-note">An average day at the OPD, counting every age group.</span>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ============ doctors ============ -->
<section class="section">
  <div class="wrap">
    <div class="section-head reveal">
      <span class="eyebrow">Our people</span>
      <h2>A teaching hospital is only as good as its teachers.</h2>
      <p>AFH is the attached teaching hospital of Abu Umara Medical &amp; Dental College, a constituent college of Green International University — so the consultants who treat you also train the next generation.</p>
    </div>
    <div class="doctor-grid" id="home-doctors"></div>
    <div style="margin-top:28px;display:flex;gap:14px;flex-wrap:wrap;align-items:center">
      <a class="btn btn--ghost" href="doctors.html">See the full team <svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-arrow"></use></svg></a>
      <p style="font-size:.88rem;color:var(--muted);margin:0">CPSP-recognised for FCPS and MCPS training.</p>
    </div>
  </div>
</section>

<!-- ============ leadership ============ -->
<section class="section section--tint" id="leadership">
  <div class="wrap">
    <div class="section-head reveal">
      <span class="eyebrow">Leadership</span>
      <h2>In their own words.</h2>
      <p>Messages published by the hospital's Patron in Chief, Chairman and Medical Superintendent.</p>
    </div>
    <div class="leader-grid">
      <article class="leader-card reveal">
        <div class="leader-photo">
          <x-media slug="leader-hanif" sizes="(max-width: 720px) 92vw, 30vw" alt="Mian Muhammad Hanif (SI), Patron in Chief of Ali Fatima Hospital" decoding="async" loading="lazy" />
        </div>
        <blockquote>“Our commitment to healthcare excellence is reflected through our advanced medical facilities, qualified healthcare professionals, and patient-centred approach to treatment and care. At Ali Fatima Hospital, your health and well-being remain our highest priority. We strive to combine compassion, innovation and modern medical practices to provide quality healthcare services for our community.”</blockquote>
        <div class="sig"><b>Mian Muhammad Hanif (SI)</b><span>Patron in Chief</span></div>
      </article>
      <article class="leader-card reveal">
        <div class="leader-photo">
          <x-media slug="leader-amin" sizes="(max-width: 720px) 92vw, 30vw" alt="Muhammad Haider Amin, Chairman of Ali Fatima Hospital" decoding="async" loading="lazy" />
        </div>
        <blockquote>“We are committed to providing quality healthcare with compassion, professionalism and excellence. As Chairman, I take pride in leading a dedicated team focused on delivering patient-centred care through modern medical facilities, experienced healthcare professionals, and a strong commitment to community well-being.”</blockquote>
        <div class="sig"><b>Muhammad Haider Amin</b><span>Chairman</span></div>
      </article>
      <article class="leader-card reveal">
        <div class="leader-photo">
          <x-media slug="leader-mustafa" sizes="(max-width: 720px) 92vw, 30vw" alt="Dr Dimple Mustafa, Medical Superintendent of Ali Fatima Hospital" decoding="async" loading="lazy" />
        </div>
        <blockquote>“Our hospital stands at the confluence of clinical excellence, academic rigour and humanitarian service, and we remain committed to our founding values: care without discrimination, education without compromise, and innovation with integrity. We take pride in being a referral centre for complex cases, serving not only our immediate community but patients from across the region.”</blockquote>
        <div class="sig"><b>Dr Dimple Mustafa</b><span>Medical Superintendent</span></div>
      </article>
    </div>
  </div>
</section>

<!-- ============ charity ============ -->
<section class="section charity" id="charity">
  <div class="wrap charity-grid">
    <div class="reveal">
      <span class="eyebrow">Our promise</span>
      <h2>Care without discrimination is not a slogan here.</h2>
      <p>Ali Fatima Hospital operates under the Madinah Foundation, a non-profit approved under Section 47(1)(d) of the Income Tax Ordinance 1979. Its stated commitment is free medical and health services for the underprivileged — consultation, investigations, diagnosis, treatment, medicines, surgery and hospitalisation.</p>
      <div class="charity-stats">
        <div><b>8</b><span>Regulatory bodies &amp; certifications</span></div>
        <div><b>15+</b><span>Clinical disciplines</span></div>
        <div><b>24/7</b><span>Emergency, every day</span></div>
        <div><b>1</b><span>Community, served since inception</span></div>
      </div>
      <div style="display:flex;gap:12px;flex-wrap:wrap">
        <a class="btn btn--light" href="about.html">Read our mission <svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-arrow"></use></svg></a>
        <a class="btn btn--crimson" href="contact.html">Talk to our team</a>
      </div>
    </div>
    <div class="charity-media reveal-img">
      <x-media slug="charity-faces" sizes="(max-width: 900px) 100vw, 44vw" alt="A doctor examining a child at a community medical camp" decoding="async" loading="lazy" />
      <div class="caption">Community camps and free clinics run alongside inpatient care throughout the year.</div>
    </div>
  </div>
</section>

<!-- ============ milestones ============ -->
<section class="section stories" id="milestones">
  <div class="wrap">
    <div class="section-head reveal">
      <span class="eyebrow">Milestones</span>
      <h2>Moments that shaped AFH.</h2>
      <p>Documented on the hospital's own channels and in the public record.</p>
    </div>
    <div class="story-shell" id="story-shell">
      <div class="story-track" id="story-track"></div>
    </div>
    <div class="story-controls">
      <button class="story-btn" id="story-prev" aria-label="Previous milestone"><svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-arrow-left"></use></svg></button>
      <button class="story-btn" id="story-next" aria-label="Next milestone"><svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-arrow"></use></svg></button>
      <span class="story-dots" id="story-dots" aria-hidden="true"></span>
    </div>
  </div>
</section>

<!-- ============ news ============ -->
<section class="section">
  <div class="wrap">
    <div class="section-head reveal">
      <span class="eyebrow">News &amp; awareness</span>
      <h2>What the hospital is talking about.</h2>
    </div>
    <div class="news-grid" id="news-grid"></div>
  </div>
</section>

<!-- ============ visit ============ -->
<section class="section section--sand" id="visit">
  <div class="wrap visit-grid">
    <div class="reveal">
      <span class="eyebrow">Visit us</span>
      <h2>9 km down Raiwind Road, open every hour of the year.</h2>
      <div class="visit-card" style="margin-top:24px">
        <div class="visit-list">
          <div class="visit-row">
            <span class="v-ico"><svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-pin"></use></svg></span>
            <div><b>Address</b><span>Bhobtian Avenue, 9 km Raiwind Road, Bhobtian Chowk, Lahore</span></div>
          </div>
          <div class="visit-row">
            <span class="v-ico"><svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-phone"></use></svg></span>
            <div><b>Telephone</b><a href="tel:+924235459806">042-35459806</a> · <a href="tel:+924235459805">+92 42 35459805</a></div>
          </div>
          <div class="visit-row">
            <span class="v-ico"><svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-clock"></use></svg></span>
            <div><b>Hours</b><span>Open 24 hours, Monday to Sunday — including public holidays</span></div>
          </div>
          <div class="visit-row">
            <span class="v-ico"><svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-doc"></use></svg></span>
            <div><b>Email</b><a href="mailto:info@afh.org.pk">info@afh.org.pk</a></div>
          </div>
        </div>
        <a class="btn btn--primary btn--block" href="https://www.google.com/maps/search/?api=1&amp;query=Ali+Fatima+Hospital+Raiwind+Road+Lahore" target="_blank" rel="noopener">Get directions <svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-pin"></use></svg></a>
      </div>
    </div>
    <div class="map-shell reveal-img">
      <x-media slug="hospital" sizes="(max-width: 1100px) 100vw, 48vw" alt="Ali Fatima Hospital on Raiwind Road, Lahore, seen across the front lawn" decoding="async" loading="lazy" />
      <div class="map-overlay">
        <b>Bhobtian Chowk</b>
        <p>Raiwind Road, Lahore — 9 km from the city end of the corridor, on the same avenue as Green International University.</p>
        <a class="link-arrow" href="contact.html">Plan your visit <svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-arrow"></use></svg></a>
      </div>
    </div>
  </div>
</section>

<!-- ============ cta ============ -->
<section style="padding:0 0 clamp(26px,3.2vw,44px)">
  <div class="wrap">
    <div class="cta-band reveal">
      <div>
        <h2>Your health cannot wait for a callback queue.</h2>
        <p>Request an appointment online, or call and speak to a person — day or night.</p>
      </div>
      <div class="cta-actions">
        <a class="btn btn--light" href="appointments.html">Book an appointment</a>
        <a class="btn" style="background:rgba(255,255,255,.14);border-color:rgba(255,255,255,.32)" href="tel:+924235459806">
          <svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-phone"></use></svg> 042-35459806
        </a>
      </div>
    </div>
  </div>
</section>
</main>
@endsection

@section('scripts')
@verbatim
<script>
  /* home page: render the four consultants closest to the leadership */
  (function () {
    var el = document.getElementById("home-doctors");
    if (!el || !window.DOCTORS) return;
    var pick = window.DOCTORS.slice(0, 4);
    el.innerHTML = pick.map(function (d) {
      var initials = d.name.replace(/^(Dr\.|Prof\.|Mr\.|Ms\.|Madam)\s*/i, "").split(/\s+/).slice(0, 2).map(function (w) { return w[0]; }).join("").toUpperCase();
      return '<article class="doctor-card reveal">'
        + '<div class="avatar" aria-hidden="true">' + initials + '</div>'
        + '<b>' + d.name + '</b>'
        + '<span class="role">' + d.role + '</span>'
        + '<span class="spec">' + d.dept + '</span>'
        + '<div class="doc-foot"><span>AFH Lahore</span>'
        + '<a href="appointments.html?doctor=' + encodeURIComponent(d.name) + '">Request</a></div>'
        + '</article>';
    }).join("");
    document.querySelectorAll("#home-doctors .reveal").forEach(function (n) { n.classList.add("is-in"); });
  })();
  document.addEventListener("click", function (e) {
    var t = e.target.closest("[data-open-chat]");
    if (t) { e.preventDefault(); var b = document.getElementById("chat-open"); if (b) b.click(); }
  });
</script>
@endverbatim
@endsection
