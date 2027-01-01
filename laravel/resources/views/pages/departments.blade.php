@extends('layouts.app')

@section('title', "Departments & Specialities — Ali Fatima Hospital Lahore")
@section('description', "Fifteen clinical disciplines and units at Ali Fatima Hospital Lahore: cardiology, gastroenterology, nephrology and dialysis, pulmonology, paediatrics, psychiatry, dermatology, surgery, orthopaedics, neurosurgery, urology, gynae, ophthalmology, ENT and maxillofacial surgery.")
@section('body_attrs', "")

@section('content')
<main id="main">
<section class="page-hero">
  
    <div class="wrap ph-grid">
      <div class="ph-copy">
<nav class="crumbs" aria-label="Breadcrumb">
      <a href="index.html">Home</a>
      <svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-arrow"></use></svg>
      <span aria-current="page">Departments</span>
    </nav>
    <span class="eyebrow">Clinical services</span>
    <h1>All the treatment your family needs, under one roof.</h1>
    <p>Fifteen disciplines across medicine and surgery, plus the diagnostic and critical-care units that support them. If you are unsure which department fits your concern, call <a href="tel:+924235459806">042-35459806</a> and our team will guide you.</p>
      </div>
    <figure class="ph-media reveal-img">
      <x-media slug="ot" sizes="(max-width: 960px) 100vw, 46vw" alt="A surgical team operating in one of the modular theatres" decoding="async" loading="lazy" />
    </figure>
  </div>
  </section>

<section class="section">
  <div class="wrap">
    <div id="dept-grid" class="reveal"></div>
  </div>
</section>

<section class="section section--tint">
  <div class="wrap">
    <div class="section-head reveal">
      <span class="eyebrow">Supporting units</span>
      <h2>The units that make surgery and critical care possible.</h2>
      <p>Diagnostics, intensive care and the operating theatres are staffed and equipped on site, so treatment does not pause for a referral elsewhere.</p>
    </div>
    <div class="dept-grid" id="unit-grid"></div>
  </div>
</section>

<section class="section">
  <div class="wrap feature">
    <div class="reveal">
      <span class="eyebrow">Diagnostics</span>
      <h2>Imaging that answers the question the first time.</h2>
      <p class="lede">Radiology at AFH covers ultrasound and Doppler, a 128-slice CT scanner, a 1.5-tesla MRI and an angiography suite, supported by an on-site medical laboratory.</p>
      <ul class="feature-list">
        <li><span class="f-ico"><svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-check"></use></svg></span><div><b>Licensed for radiation services</b> by the Pakistan Nuclear Regulatory Authority.</div></li>
        <li><span class="f-ico"><svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-check"></use></svg></span><div><b>Blood bank at PBTA “A” category</b>, with transplant oversight under PHOTA.</div></li>
        <li><span class="f-ico"><svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-check"></use></svg></span><div><b>Radiology teaching</b> — the department takes part in World Radiology Day programmes with Green International University.</div></li>
      </ul>
      <a class="btn btn--ghost" href="contact.html#reports">How to collect a report <svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-arrow"></use></svg></a>
    </div>
    <div class="feature-media reveal-img">
      <div class="shot">
        <x-media slug="ct" sizes="(max-width: 960px) 100vw, 46vw" alt="An MRI scanner suite in the radiology department" decoding="async" loading="lazy" />
      </div>
      <div class="pill-stat"><b>128</b><span>CT slices</span></div>
    </div>
  </div>
</section>

<section style="padding:0 0 clamp(26px,3.2vw,44px)">
  <div class="wrap">
    <div class="cta-band reveal">
      <div>
        <h2>Ready to see a specialist?</h2>
        <p>Request an OPD appointment and we will confirm the day and time with you.</p>
      </div>
      <div class="cta-actions">
        <a class="btn btn--light" href="appointments.html">Book an appointment</a>
        <a class="btn" style="background:rgba(255,255,255,.14);border-color:rgba(255,255,255,.32)" href="tel:+924235459806"><svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-phone"></use></svg> Call the hospital</a>
      </div>
    </div>
  </div>
</section>
</main>
@endsection
