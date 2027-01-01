@extends('layouts.app')

@section('title', "Achievements & Awards — Ali Fatima Hospital Lahore")
@section('description', "The recognition record of Ali Fatima Hospital: ISO 9001:2015, PHC, PMDC, CPSP, PNRA, PNC, PHOTA and PBTA licences, clinical milestones and the Lifetime Achievement Award of its Patron in Chief.")
@section('body_attrs', "")

@section('content')
<main id="main">
<section class="page-hero">
  
    <div class="wrap ph-grid">
      <div class="ph-copy">
<nav class="crumbs" aria-label="Breadcrumb">
      <a href="index.html">Home</a>
      <svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-arrow"></use></svg>
      <span aria-current="page">Achievements & Awards</span>
    </nav>
    <span class="eyebrow">Recognition</span>
    <h1>What the record actually says.</h1>
    <p>Licences, certifications, clinical firsts and honours — each one traceable to the hospital's own publications or an official record, with no embellishment.</p>
      </div>
      <figure class="ph-media reveal-img">
      <x-media slug="recognition" sizes="(max-width: 960px) 100vw, 46vw" alt="Ali Fatima Hospital receiving a recognition award" decoding="async" loading="lazy" />
    </figure>
    </div>
  </section>

<section class="section">
  <div class="wrap">
    <div class="section-head reveal">
      <span class="eyebrow">Certifications</span>
      <h2>Eight regulatory bodies.</h2>
      <p>Published on the hospital homepage and repeated in the Medical Superintendent's message. Licence numbers and validity dates are available from the administration office on request.</p>
    </div>
    <div class="cert-band">
        <figure class="cert-mark reveal">
          <x-media slug="cert-iso" alt="ISO 9001:2015 mark" loading="lazy" decoding="async" />
          <figcaption><b>ISO 9001:2015</b></figcaption>
        </figure>
        <figure class="cert-mark reveal">
          <x-media slug="cert-phc" alt="Punjab Healthcare Commission mark" loading="lazy" decoding="async" />
          <figcaption><b>Punjab Healthcare Commission</b></figcaption>
        </figure>
        <figure class="cert-mark reveal">
          <x-media slug="cert-pmdc" alt="PMDC mark" loading="lazy" decoding="async" />
          <figcaption><b>PMDC</b></figcaption>
        </figure>
        <figure class="cert-mark reveal">
          <x-media slug="cert-cpsp" alt="CPSP mark" loading="lazy" decoding="async" />
          <figcaption><b>CPSP</b></figcaption>
        </figure>
        <figure class="cert-mark reveal">
          <x-media slug="cert-pnra" alt="PNRA mark" loading="lazy" decoding="async" />
          <figcaption><b>PNRA</b></figcaption>
        </figure>
        <figure class="cert-mark reveal">
          <x-media slug="cert-pnc" alt="Pakistan Nursing Council mark" loading="lazy" decoding="async" />
          <figcaption><b>Pakistan Nursing Council</b></figcaption>
        </figure>
        <figure class="cert-mark reveal">
          <x-media slug="cert-phota" alt="PHOTA mark" loading="lazy" decoding="async" />
          <figcaption><b>PHOTA</b></figcaption>
        </figure>
        <figure class="cert-mark reveal">
          <x-media slug="cert-pbta" alt="PBTA — “A” category mark" loading="lazy" decoding="async" />
          <figcaption><b>PBTA — &ldquo;A&rdquo; category</b></figcaption>
        </figure>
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
      <a class="btn btn--ghost" href="index.html#leadership">Read the leadership messages <svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-arrow"></use></svg></a>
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
      <div class="shot"><x-media slug="ot" sizes="(max-width: 960px) 100vw, 46vw" alt="A surgical team operating in one of the modular theatres" decoding="async" loading="lazy" /></div>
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

<section style="padding:0 0 clamp(26px,3.2vw,44px)">
  <div class="wrap">
    <div class="cta-band reveal">
      <div><h2>See the care behind the record.</h2><p>Book a consultation, or visit the hospital any hour of any day.</p></div>
      <div class="cta-actions">
        <a class="btn btn--light" href="appointments.html">Book an appointment</a>
        <a class="btn" style="background:rgba(255,255,255,.14);border-color:rgba(255,255,255,.32)" href="tel:+924235459806"><svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-phone"></use></svg> 042-35459806</a>
      </div>
    </div>
  </div>
</section>

<script>document.addEventListener("DOMContentLoaded",function(){document.querySelectorAll(".reveal,.reveal-img").forEach(function(el){el.classList.add("is-in")})});</script>
</main>
@endsection
