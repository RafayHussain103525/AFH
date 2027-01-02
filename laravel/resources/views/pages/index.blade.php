@extends('layouts.app')
@php use App\Features\Pages\Services\PageContent as PC; @endphp

@section('title', PC::text('home.meta.title'))
@section('description', PC::text('home.meta.description'))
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
    @foreach (PC::items('home', 'hero_slides') as $i => $slide)
      @if ($i === 0)
        <x-media slug="{{ $slide->picture?->slug ?? 'hospital-hero' }}" class="slide slide--front is-active" sizes="100vw" alt="{{ $slide->title }}" decoding="async" fetchpriority="high" />
      @else
        <x-media slug="{{ $slide->picture?->slug ?? 'hospital-hero' }}" class="slide" sizes="100vw" alt="{{ $slide->title }}" decoding="async" loading="lazy" />
      @endif
    @endforeach
    <span class="hero-crest" aria-hidden="true"><img src="/assets/afh-logo.webp" alt="" width="72" height="72"></span>
    <div class="slide-dots" role="tablist" aria-label="Hospital photographs">
      @foreach (PC::items('home', 'hero_slides') as $i => $slide)
        <button type="button" role="tab" class="{{ $i === 0 ? 'is-active' : '' }}" aria-selected="{{ $i === 0 ? 'true' : 'false' }}" aria-label="{{ $slide->subtitle ?: $slide->title }}"></button>
      @endforeach
    </div>
  </figure>

  <div class="wrap hero-body">
    <div class="hero-copy">
      <span class="eyebrow">{{ PC::text('home.hero.eyebrow') }}</span>
      <h1>{!! PC::text('home.hero.title') !!}</h1>
      <p class="hero-lede">{!! PC::text('home.hero.lede') !!}</p>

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
        <div><b>{{ PC::text('home.emergency.title') }}</b><span>{{ PC::text('home.emergency.note') }}</span></div>
      </div>
      <div class="hero-stats">
        @foreach (PC::items('home', 'hero_stats') as $s)
          <div class="hero-stat"><b>{{ $s->metaValue('value') }}</b><span>{{ $s->title }}</span></div>
        @endforeach
      </div>
    </aside>
  </div>
</section>

<!-- ============ quick actions ============ -->
<section class="quick" aria-label="Quick actions">
  <div class="wrap quick-grid">
    @foreach (PC::items('home', 'quick_actions') as $q)
      <a class="quick-card" href="{{ $q->metaValue('href', 'contact.html') }}">
        <span class="q-ico"><svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#{{ $q->metaValue('icon', 'i-arrow') }}"></use></svg></span>
        <div><b>{{ $q->title }}</b><small>{{ $q->subtitle }}</small></div>
      </a>
    @endforeach
  </div>
</section>

<!-- ============ specialities ============ -->
<section class="section" id="specialities">
  <div class="wrap">
    <div class="section-head reveal">
      <span class="eyebrow">{{ PC::text('home.spec.eyebrow') }}</span>
      <h2>{{ PC::text('home.spec.title') }}</h2>
      <p>{{ PC::text('home.spec.text') }}</p>
    </div>
    <div class="spec-grid" id="spec-grid"></div>
    <div class="spec-foot reveal">
      <a class="btn btn--ghost" href="departments.html">All departments &amp; units <svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-arrow"></use></svg></a>
      <p>{{ PC::text('home.spec.foot') }}</p>
    </div>
  </div>
</section>

<!-- ============ triage ============ -->
<section class="section section--sand" id="triage">
  <div class="wrap">
    <div class="section-head section-head--center reveal">
      <span class="eyebrow">{{ PC::text('home.triage.eyebrow') }}</span>
      <h2>{{ PC::text('home.triage.title') }}</h2>
      <p>{{ PC::text('home.triage.text') }}</p>
    </div>
    <div class="triage-grid">
      @foreach (PC::items('home', 'triage_cards') as $i => $t)
        <article class="triage-card reveal {{ $i === 0 ? 'triage-card--urgent' : '' }}">
          <span class="triage-ico"><svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#{{ $i === 0 ? 'i-alert' : ($i === 1 ? 'i-calendar' : 'i-chat') }}"></use></svg></span>
          <h3>{{ $t->title }}</h3>
          <p>{{ $t->body }}</p>
          <div class="triage-meta">
            @php $href = $t->metaValue('href', '#'); @endphp
            @if ($href === '#')
              <a href="#" data-open-chat>{{ $t->metaValue('action') }}</a>
            @else
              <a href="{{ $href }}">{{ $t->metaValue('action') }}</a>
            @endif
          </div>
        </article>
      @endforeach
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
      <span class="eyebrow">{{ PC::text('home.facilities.eyebrow') }}</span>
      <h2>{{ PC::text('home.facilities.title') }}</h2>
      <p class="lede">{{ PC::text('home.facilities.lede') }}</p>
      <ul class="feature-list">
        @foreach (PC::items('home', 'facility_points') as $p)
          <li><span class="f-ico"><svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-check"></use></svg></span><div><b>{{ $p->title }}</b> {{ $p->body }}</div></li>
        @endforeach
      </ul>
      <a class="btn btn--primary" href="departments.html">Explore departments <svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-arrow"></use></svg></a>
    </div>
  </div>
</section>

<!-- ============ stat band ============ -->
<section class="section section--dark" style="padding-block:clamp(34px,4.2vw,56px)">
  <div class="wrap">
    <div class="section-head reveal" style="max-width:640px">
      <span class="eyebrow">{{ PC::text('home.stats.eyebrow') }}</span>
      <h2>{{ PC::text('home.stats.title') }}</h2>
      <p style="color:#c9a9a2">{{ PC::text('home.stats.text') }}</p>
    </div>
    <div class="stat-band reveal">
      @foreach (PC::items('home', 'stats') as $s)
        @php
          $num = preg_replace('/[^0-9.]/', '', $s->metaValue('value'));
          $suffix = $s->metaValue('suffix');
        @endphp
        <div class="stat">
          <span class="stat-ico" aria-hidden="true"><svg class="ico"><use href="/assets/icons.svg?v=2#{{ $s->metaValue('icon', 'i-pulse') }}"></use></svg></span>
          <div class="stat-body">
            <b><span data-count="{{ $num !== '' ? $num : '0' }}">{{ $s->metaValue('value') }}</span>@if ($suffix !== '')<em>{{ $suffix }}</em>@endif</b>
            <strong>{{ $s->title }}</strong>
            <span class="stat-note">{{ $s->body }}</span>
          </div>
        </div>
      @endforeach
    </div>
  </div>
</section>

<!-- ============ doctors ============ -->
<section class="section">
  <div class="wrap">
    <div class="section-head reveal">
      <span class="eyebrow">{{ PC::text('home.doctors.eyebrow') }}</span>
      <h2>{{ PC::text('home.doctors.title') }}</h2>
      <p>{{ PC::text('home.doctors.text') }}</p>
    </div>
    <div class="doctor-grid" id="home-doctors"></div>
    <div style="margin-top:28px;display:flex;gap:14px;flex-wrap:wrap;align-items:center">
      <a class="btn btn--ghost" href="doctors.html">See the full team <svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-arrow"></use></svg></a>
      <p style="font-size:.88rem;color:var(--muted);margin:0">{{ PC::text('home.doctors.note') }}</p>
    </div>
  </div>
</section>

<!-- ============ leadership ============ -->
<section class="section section--tint" id="leadership">
  <div class="wrap">
    <div class="section-head reveal">
      <span class="eyebrow">{{ PC::text('home.leadership.eyebrow') }}</span>
      <h2>{{ PC::text('home.leadership.title') }}</h2>
      <p>{{ PC::text('home.leadership.text') }}</p>
    </div>
    <div class="leader-grid">
      @foreach (PC::items('home', 'leaders') as $l)
        <article class="leader-card reveal">
          <div class="leader-photo">
            <x-media slug="{{ $l->picture?->slug ?? 'leader-hanif' }}" sizes="(max-width: 720px) 92vw, 30vw" alt="{{ $l->title }}, {{ $l->subtitle }} of Ali Fatima Hospital" decoding="async" loading="lazy" />
          </div>
          <blockquote>{{ $l->body }}</blockquote>
          <div class="sig"><b>{{ $l->title }}</b><span>{{ $l->subtitle }}</span></div>
        </article>
      @endforeach
    </div>
  </div>
</section>

<!-- ============ charity ============ -->
<section class="section charity" id="charity">
  <div class="wrap charity-grid">
    <div class="reveal">
      <span class="eyebrow">{{ PC::text('home.charity.eyebrow') }}</span>
      <h2>{{ PC::text('home.charity.title') }}</h2>
      <p>{{ PC::text('home.charity.text') }}</p>
      <div class="charity-stats">
        @foreach (PC::items('home', 'charity_stats') as $c)
          <div><b>{{ $c->metaValue('value') }}</b><span>{{ $c->title }}</span></div>
        @endforeach
      </div>
      <div style="display:flex;gap:12px;flex-wrap:wrap">
        <a class="btn btn--light" href="about.html">Read our mission <svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-arrow"></use></svg></a>
        <a class="btn btn--crimson" href="contact.html">Talk to our team</a>
      </div>
    </div>
    <div class="charity-media reveal-img">
      <x-media slug="charity-faces" sizes="(max-width: 900px) 100vw, 44vw" alt="A doctor examining a child at a community medical camp" decoding="async" loading="lazy" />
      <div class="caption">{{ PC::text('home.charity.caption') }}</div>
    </div>
  </div>
</section>

<!-- ============ milestones ============ -->
<section class="section stories" id="milestones">
  <div class="wrap">
    <div class="section-head reveal">
      <span class="eyebrow">{{ PC::text('home.milestones.eyebrow') }}</span>
      <h2>{{ PC::text('home.milestones.title') }}</h2>
      <p>{{ PC::text('home.milestones.text') }}</p>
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
      <span class="eyebrow">{{ PC::text('home.news.eyebrow') }}</span>
      <h2>{{ PC::text('home.news.title') }}</h2>
    </div>
    <div class="news-grid" id="news-grid"></div>
  </div>
</section>

<!-- ============ visit ============ -->
<section class="section section--sand" id="visit">
  <div class="wrap visit-grid">
    <div class="reveal">
      <span class="eyebrow">{{ PC::text('home.visit.eyebrow') }}</span>
      <h2>{{ PC::text('home.visit.title') }}</h2>
      <div class="visit-card" style="margin-top:24px">
        <div class="visit-list">
          <div class="visit-row">
            <span class="v-ico"><svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-pin"></use></svg></span>
            <div><b>Address</b><span>{{ PC::text('site.address_short') }}</span></div>
          </div>
          <div class="visit-row">
            <span class="v-ico"><svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-phone"></use></svg></span>
            <div><b>Telephone</b><a href="tel:{{ PC::text('site.phone_href') }}">{{ PC::text('site.phone') }}</a> · <a href="tel:{{ PC::text('site.phone_alt_href') }}">{{ PC::text('site.phone_alt') }}</a></div>
          </div>
          <div class="visit-row">
            <span class="v-ico"><svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-clock"></use></svg></span>
            <div><b>Hours</b><span>{{ PC::text('site.hours') }}</span></div>
          </div>
          <div class="visit-row">
            <span class="v-ico"><svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-doc"></use></svg></span>
            <div><b>Email</b><a href="mailto:{{ PC::text('site.email') }}">{{ PC::text('site.email') }}</a></div>
          </div>
        </div>
        <a class="btn btn--primary btn--block" href="{{ PC::text('site.maps') }}" target="_blank" rel="noopener">Get directions <svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-pin"></use></svg></a>
      </div>
    </div>
    <div class="map-shell reveal-img">
      <x-media slug="hospital" sizes="(max-width: 1100px) 100vw, 48vw" alt="Ali Fatima Hospital on Raiwind Road, Lahore, seen across the front lawn" decoding="async" loading="lazy" />
      <div class="map-overlay">
        <b>{{ PC::text('home.visit.map_title') }}</b>
        <p>{{ PC::text('home.visit.map_text') }}</p>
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
        <h2>{{ PC::text('home.cta.title') }}</h2>
        <p>{{ PC::text('home.cta.text') }}</p>
      </div>
      <div class="cta-actions">
        <a class="btn btn--light" href="appointments.html">{{ PC::text('home.cta.primary') }}</a>
        <a class="btn" style="background:rgba(255,255,255,.14);border-color:rgba(255,255,255,.32)" href="tel:{{ PC::text('site.phone_href') }}">
          <svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-phone"></use></svg> {{ PC::text('site.phone') }}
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
    var esc = function (s) { return String(s == null ? "" : s).replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;"); };
    var pick = window.DOCTORS.slice(0, 4);
    el.innerHTML = pick.map(function (d) {
      var initials = d.name.replace(/^(Dr\.|Prof\.|Mr\.|Ms\.|Madam)\s*/i, "").split(/\s+/).slice(0, 2).map(function (w) { return w[0]; }).join("").toUpperCase();
      return '<article class="doctor-card reveal">'
        + '<div class="avatar" aria-hidden="true">' + esc(initials) + '</div>'
        + '<b>' + esc(d.name) + '</b>'
        + '<span class="role">' + esc(d.role) + '</span>'
        + '<span class="spec">' + esc(d.dept) + '</span>'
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
