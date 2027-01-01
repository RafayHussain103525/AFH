@extends('layouts.app')

@section('title', "Find a Doctor — Ali Fatima Hospital Lahore")
@section('description', "Search consultants at Ali Fatima Hospital Lahore by name or speciality. Meet the leadership, heads of department and consultants named in the hospital's public record.")
@section('body_attrs', "")

@section('content')
<main id="main">
<section class="page-hero">
  
    <div class="wrap ph-grid">
      <div class="ph-copy">
<nav class="crumbs" aria-label="Breadcrumb">
      <a href="index.html">Home</a>
      <svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-arrow"></use></svg>
      <span aria-current="page">Find a doctor</span>
    </nav>
    <span class="eyebrow">Our consultants</span>
    <h1>Find the person who will look after you.</h1>
    <p>Search by name, speciality or department. Every profile below is drawn from Ali Fatima Hospital's own published record — the full consultant panel, including visiting faculty, is confirmed with you when you book.</p>
    <div style="position:relative;margin-top:26px;max-width:570px">
      <div class="search-shell">
        <svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-search"></use></svg>
        <label class="sr-only" for="doctor-search">Search consultants</label>
        <input id="doctor-search" type="search" placeholder="Search by name, department or role…" autocomplete="off">
      </div>
    </div>
      </div>
    <figure class="ph-media reveal-img">
      <x-media slug="ward-rounds" sizes="(max-width: 960px) 100vw, 46vw" alt="A consultant-led ward round" decoding="async" loading="lazy" />
    </figure>
  </div>
  </section>

<section class="section">
  <div class="wrap">
    <div class="filter-bar" role="group" aria-label="Filter consultants">
      <button class="filter-chip" data-filter="all" aria-pressed="true">All</button>
      <button class="filter-chip" data-filter="medicine" aria-pressed="false">Medicine</button>
      <button class="filter-chip" data-filter="surgery" aria-pressed="false">Surgery &amp; eye</button>
      <button class="filter-chip" data-filter="leadership" aria-pressed="false">Leadership &amp; nursing</button>
    </div>
    <div class="doctor-grid" id="doctor-grid"></div>

    <div class="notice" style="margin-top:28px">
      <svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-alert"></use></svg>
      <div><b>A note on this directory.</b> AFH's own website lists the "Find a Doctor" section without populated profiles. This page therefore includes only the consultants, leaders and nursing staff named in the hospital's public record, with their published roles — no qualifications or credentials have been invented. For an appointment with any other consultant, call <a href="tel:+924235459806">042-35459806</a>.</div>
    </div>
  </div>
</section>

<section class="section section--sand">
  <div class="wrap feature feature--flip">
    <div class="feature-media reveal-img">
      <div class="shot shot--tall">
        <x-media slug="peds" sizes="(max-width: 960px) 100vw, 46vw" alt="A nurse caring for a newborn in the neonatal intensive care unit" decoding="async" loading="lazy" />
      </div>
      <div class="pill-stat"><b>1K+</b><span>healing hands</span></div>
    </div>
    <div class="reveal">
      <span class="eyebrow">The team behind the consultant</span>
      <h2>Nurses, paramedics and residents — trained here, on shift now.</h2>
      <p class="lede">The hospital describes a highly skilled team of doctors, nurses, paramedics and support staff providing advanced diagnostic, therapeutic and surgical services across all major specialities.</p>
      <ul class="feature-list">
        <li><span class="f-ico"><svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-check"></use></svg></span><div><b>Nursing partnership with GIU.</b> A collaborative programme with Green International University's School of Nursing, launched with AFH's nursing leadership.</div></li>
        <li><span class="f-ico"><svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-check"></use></svg></span><div><b>Postgraduate training.</b> CPSP-recognised FCPS and MCPS programmes, advertised by the hospital.</div></li>
        <li><span class="f-ico"><svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-check"></use></svg></span><div><b>Monthly clinicopathological conference.</b> A structured academic-clinical review, published on the hospital's channel.</div></li>
      </ul>
      <a class="btn btn--primary" href="appointments.html">Request a consultation <svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-arrow"></use></svg></a>
    </div>
  </div>
</section>
</main>
@endsection
