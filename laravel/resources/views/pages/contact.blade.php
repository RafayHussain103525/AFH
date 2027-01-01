@extends('layouts.app')

@section('title', "Patient Care, Visiting & Contact — Ali Fatima Hospital Lahore")
@section('description', "Contact Ali Fatima Hospital Lahore: 042-35459806, Bhobtian Avenue, 9 km Raiwind Road. Opening hours, visiting, lab reports, feedback and directions.")
@section('body_attrs', "")

@section('content')
<main id="main">
<section class="page-hero">
  
    <div class="wrap ph-grid">
      <div class="ph-copy">
<nav class="crumbs" aria-label="Breadcrumb">
      <a href="index.html">Home</a>
      <svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-arrow"></use></svg>
      <span aria-current="page">Patient care</span>
    </nav>
    <span class="eyebrow">Contact &amp; visiting</span>
    <h1>Someone is here, at every hour.</h1>
    <p>Ali Fatima Hospital is open 24 hours, Monday to Sunday. Call, write, or come to Bhobtian Chowk on Raiwind Road — our team will help with appointments, OPD details, emergency support and guidance for hospital services.</p>
      </div>
    <figure class="ph-media reveal-img">
      <x-media slug="hospital" sizes="(max-width: 960px) 100vw, 46vw" alt="Ali Fatima Hospital on Raiwind Road, Lahore, seen across the front lawn" decoding="async" loading="lazy" />
    </figure>
  </div>
  </section>

<section class="section">
  <div class="wrap visit-grid">
    <div class="reveal">
      <div class="visit-card">
        <h2 style="font-size:1.35rem">Reach the hospital</h2>
        <div class="visit-list">
          <div class="visit-row">
            <span class="v-ico"><svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-pin"></use></svg></span>
            <div><b>Address</b><span>Bhobtian Avenue, 9 km Raiwind Road, Bhobtian Chowk, Lahore, Punjab, Pakistan</span></div>
          </div>
          <div class="visit-row">
            <span class="v-ico"><svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-phone"></use></svg></span>
            <div><b>Telephone</b><a href="tel:+924235459806">042-35459806</a> · <a href="tel:+924235459805">+92 42 35459805</a></div>
          </div>
          <div class="visit-row">
            <span class="v-ico"><svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-doc"></use></svg></span>
            <div><b>Email</b><a href="mailto:info@afh.org.pk">info@afh.org.pk</a></div>
          </div>
          <div class="visit-row">
            <span class="v-ico"><svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-clock"></use></svg></span>
            <div><b>Opening hours</b><span>Open 24 hours · Monday to Sunday · all day</span></div>
          </div>
          <div class="visit-row">
            <span class="v-ico"><svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-alert"></use></svg></span>
            <div><b>Emergency</b><span>Walk in at any hour, or call <a href="tel:1122">1122</a> for ambulance services</span></div>
          </div>
        </div>
        <a class="btn btn--primary btn--block" href="https://www.google.com/maps/search/?api=1&amp;query=Ali+Fatima+Hospital+Raiwind+Road+Lahore" target="_blank" rel="noopener">Open in maps <svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-pin"></use></svg></a>
      </div>
    </div>

    <div class="reveal">
      <div class="form-shell">
        <h2 style="font-size:1.35rem;margin-bottom:6px">Send a message</h2>
        <p style="color:var(--muted);font-size:.9rem;margin-bottom:22px">For appointments or enquiries — medical information, OPD details, emergency support, or guidance for hospital services.</p>
        <form data-lead-form data-source="contact" novalidate>
          <div class="form-grid">
            <div class="field">
              <label for="c-name">Name <span class="req">*</span></label>
              <input id="c-name" name="name" type="text" autocomplete="name" required>
            </div>
            <div class="field">
              <label for="c-phone">Phone <span class="req">*</span></label>
              <input id="c-phone" name="phone" type="tel" autocomplete="tel">
            </div>
            <div class="field field--full">
              <label for="c-email">Email</label>
              <input id="c-email" name="email" type="email" autocomplete="email">
            </div>
            <div class="field field--full">
              <label for="c-subject">Subject</label>
              <input id="c-subject" name="subject" type="text" placeholder="e.g. OPD timing, report collection">
            </div>
            <div class="field field--full">
              <label for="c-message">Message</label>
              <textarea id="c-message" name="message" placeholder="How can we help?"></textarea>
            </div>
          </div>
          <button class="btn btn--primary btn--block" type="submit" style="margin-top:20px">Send message <svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-send"></use></svg></button>
          <p class="form-note">Please do not send medical records or urgent requests through this form. Call <a href="tel:+924235459806">042-35459806</a> instead.</p>
          <div class="form-status" role="status" aria-live="polite"></div>
        </form>
      </div>
    </div>
  </div>
</section>

<section class="section section--tint" id="visiting">
  <div class="wrap">
    <div class="section-head reveal">
      <span class="eyebrow">Practical information</span>
      <h2>Visiting, reports and feedback.</h2>
      <p>The details that decide how a day at the hospital feels.</p>
    </div>
    <div class="tile-row">
      <article class="tile reveal">
        <h3>Visiting inpatients</h3>
        <p style="font-size:.9rem;color:var(--muted)">Wards are open around the clock, but please keep visitors to two per patient at a time and step out during ward rounds. The neonatal and surgical ICUs limit visiting to protect patients — ask the nursing desk before entering.</p>
      </article>
      <article class="tile reveal" id="reports">
        <h3>Collecting lab reports</h3>
        <p style="font-size:.9rem;color:var(--muted)">Bring the receipt slip issued at the diagnostic desk. Reports are released from the laboratory counter. Some imaging results are handed over by the radiology team with an explanation — ask when yours will be ready.</p>
      </article>
      <article class="tile reveal">
        <h3>Feedback &amp; complaints</h3>
        <p style="font-size:.9rem;color:var(--muted)">Tell the nursing desk or the Medical Superintendent's office. You can also email <a href="mailto:info@afh.org.pk">info@afh.org.pk</a> or call <a href="tel:+924235459806">042-35459806</a>. Complaints about clinical care are reviewed by the MS office.</p>
      </article>
    </div>
    <div class="notice" style="margin-top:24px">
      <svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-alert"></use></svg>
      <div><b>Beware of unofficial agents.</b> Ali Fatima Hospital does not ask for payments through personal mobile wallets or private numbers. Pay only at hospital counters, and ask for a receipt every time.</div>
    </div>
  </div>
</section>

<section class="section">
  <div class="wrap">
    <div class="section-head reveal">
      <span class="eyebrow">Getting here</span>
      <h2>On Raiwind Road, the same avenue as the university.</h2>
    </div>
    <div class="map-shell reveal-img" style="min-height:340px">
      <x-media slug="er" sizes="(max-width: 1100px) 100vw, 48vw" alt="The hospital building at dusk" decoding="async" loading="lazy" />
      <div class="map-overlay">
        <b>Bhobtian Chowk</b>
        <p>9 km from the city end of Raiwind Road, Lahore. Look for the A.F.H crest on the gate.</p>
        <a class="btn btn--primary btn--sm" href="https://www.google.com/maps/search/?api=1&amp;query=Ali+Fatima+Hospital+Raiwind+Road+Lahore" target="_blank" rel="noopener">Get directions</a>
      </div>
    </div>
  </div>
</section>
</main>
@endsection
