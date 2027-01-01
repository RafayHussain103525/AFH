@extends('layouts.app')

@section('title', "Blog & Health Library — Ali Fatima Hospital Lahore")
@section('description', "Plain-language health awareness from the team at Ali Fatima Hospital Lahore: kidney health, breast awareness, dengue, chest pain, preparing for surgery and visiting a patient.")
@section('body_attrs', "")

@section('content')
<main id="main">
<section class="page-hero">
  
    <div class="wrap ph-grid">
      <div class="ph-copy">
<nav class="crumbs" aria-label="Breadcrumb">
      <a href="index.html">Home</a>
      <svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-arrow"></use></svg>
      <span aria-current="page">Blog</span>
    </nav>
    <span class="eyebrow">Health library</span>
    <h1>Plain language, from people who see it daily.</h1>
    <p>Short, honest awareness pieces written for patients and families — not a substitute for a consultation, but a better starting point for one.</p>
      </div>
      <figure class="ph-media reveal-img">
      <x-media slug="peds" sizes="(max-width: 960px) 100vw, 46vw" alt="A doctor examining a young patient" decoding="async" loading="lazy" />
    </figure>
    </div>
  </section>

<section class="section">
  <div class="wrap">
    <div class="news-grid" style="grid-template-columns:repeat(3,1fr)">
      <a class="news-card reveal" href="#kidney-health" style="text-decoration:none">
        <div class="n-body">
          <span class="n-meta">Kidney health</span>
          <h3>Five signs worth asking about</h3>
          <p>Kidneys rarely complain loudly. Swelling in the feet, foamy urine, unusual fatigue, rising blood pressure and a chan…</p>
          <span class="link-arrow" style="margin-top:auto;padding-top:8px;font-size:.83rem">Read <svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-arrow"></use></svg></span>
        </div>
      </a>
      <a class="news-card reveal" href="#breast-awareness" style="text-decoration:none">
        <div class="n-body">
          <span class="n-meta">Breast awareness</span>
          <h3>Know what is normal for you</h3>
          <p>Breast self-awareness means noticing change: a new lump, skin dimpling, a nipple that turns inward, or discharge. Mo…</p>
          <span class="link-arrow" style="margin-top:auto;padding-top:8px;font-size:.83rem">Read <svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-arrow"></use></svg></span>
        </div>
      </a>
      <a class="news-card reveal" href="#dengue" style="text-decoration:none">
        <div class="n-body">
          <span class="n-meta">Seasonal health</span>
          <h3>Dengue: what to watch for</h3>
          <p>Dengue is spread by the Aedes mosquito, which breeds in clean standing water — tyres, plant pots, roof tanks. Clear …</p>
          <span class="link-arrow" style="margin-top:auto;padding-top:8px;font-size:.83rem">Read <svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-arrow"></use></svg></span>
        </div>
      </a>
      <a class="news-card reveal" href="#chest-pain" style="text-decoration:none">
        <div class="n-body">
          <span class="n-meta">Emergency care</span>
          <h3>Chest pain is not a waiting room symptom</h3>
          <p>Chest pain, pressure or heaviness — especially with sweating, breathlessness, nausea or pain spreading to the arm or…</p>
          <span class="link-arrow" style="margin-top:auto;padding-top:8px;font-size:.83rem">Read <svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-arrow"></use></svg></span>
        </div>
      </a>
      <a class="news-card reveal" href="#surgery-prep" style="text-decoration:none">
        <div class="n-body">
          <span class="n-meta">Before surgery</span>
          <h3>Preparing for an operation</h3>
          <p>Bring your CNIC, previous reports and a written list of every medicine you take, including herbal remedies. Ask thre…</p>
          <span class="link-arrow" style="margin-top:auto;padding-top:8px;font-size:.83rem">Read <svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-arrow"></use></svg></span>
        </div>
      </a>
      <a class="news-card reveal" href="#visiting" style="text-decoration:none">
        <div class="n-body">
          <span class="n-meta">Hospital visits</span>
          <h3>How to visit someone in hospital</h3>
          <p>Keep visits short, keep them quiet, and stay home if you have a cough or fever — especially around newborns and ICU …</p>
          <span class="link-arrow" style="margin-top:auto;padding-top:8px;font-size:.83rem">Read <svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-arrow"></use></svg></span>
        </div>
      </a>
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
      <article id="kidney-health" style="margin-bottom:38px">
        <span class="eyebrow" style="margin-bottom:8px">Kidney health</span>
        <h3 style="font-size:1.35rem">Five signs worth asking about</h3>
        <p>Kidneys rarely complain loudly. Swelling in the feet, foamy urine, unusual fatigue, rising blood pressure and a change in how often you pass urine are all reasons to ask a doctor for a simple blood and urine test — especially if you have diabetes or a family history of kidney disease.</p>
      </article>
      <article id="breast-awareness" style="margin-bottom:38px">
        <span class="eyebrow" style="margin-bottom:8px">Breast awareness</span>
        <h3 style="font-size:1.35rem">Know what is normal for you</h3>
        <p>Breast self-awareness means noticing change: a new lump, skin dimpling, a nipple that turns inward, or discharge. Most changes are not cancer, but any new change deserves an examination. There is no wrong time to ask for one, and no age at which you should stop checking.</p>
      </article>
      <article id="dengue" style="margin-bottom:38px">
        <span class="eyebrow" style="margin-bottom:8px">Seasonal health</span>
        <h3 style="font-size:1.35rem">Dengue: what to watch for</h3>
        <p>Dengue is spread by the Aedes mosquito, which breeds in clean standing water — tyres, plant pots, roof tanks. Clear standing water weekly. Fever with severe body aches, a rash, or bleeding gums needs medical review the same day, particularly in children.</p>
      </article>
      <article id="chest-pain" style="margin-bottom:38px">
        <span class="eyebrow" style="margin-bottom:8px">Emergency care</span>
        <h3 style="font-size:1.35rem">Chest pain is not a waiting room symptom</h3>
        <p>Chest pain, pressure or heaviness — especially with sweating, breathlessness, nausea or pain spreading to the arm or jaw — is an emergency. Do not drive yourself and do not wait to see whether it passes. Go to the nearest emergency department or call 1122.</p>
      </article>
      <article id="surgery-prep" style="margin-bottom:38px">
        <span class="eyebrow" style="margin-bottom:8px">Before surgery</span>
        <h3 style="font-size:1.35rem">Preparing for an operation</h3>
        <p>Bring your CNIC, previous reports and a written list of every medicine you take, including herbal remedies. Ask three questions before you sign: what exactly is being done, what the recovery will look like, and what warning signs should bring you back.</p>
      </article>
      <article id="visiting" style="margin-bottom:38px">
        <span class="eyebrow" style="margin-bottom:8px">Hospital visits</span>
        <h3 style="font-size:1.35rem">How to visit someone in hospital</h3>
        <p>Keep visits short, keep them quiet, and stay home if you have a cough or fever — especially around newborns and ICU patients. Wash your hands on the way in and on the way out. Ask the nursing desk before bringing children or food.</p>
      </article>
      <div class="notice">
        <svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-alert"></use></svg>
        <div><b>This is not medical advice.</b> It is general awareness written to help you ask better questions. If a symptom is severe or sudden, come to the Emergency Department — open 24 hours — or call 1122.</div>
      </div>
    </div>
  </div>
</section>

<section style="padding:0 0 clamp(26px,3.2vw,44px)">
  <div class="wrap">
    <div class="cta-band reveal">
      <div><h2>Have a question the article did not answer?</h2><p>Ask Fatima Care AI, or speak to our team directly.</p></div>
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
