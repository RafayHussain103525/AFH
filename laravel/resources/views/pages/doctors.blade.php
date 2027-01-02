@extends('layouts.app')
@php use App\Features\Pages\Services\PageContent as PC; @endphp

@section('title', PC::text('doctors.meta.title'))
@section('description', PC::text('doctors.meta.description'))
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
    <span class="eyebrow">{{ PC::text('doctors.hero.eyebrow') }}</span>
    <h1>{{ PC::text('doctors.hero.title') }}</h1>
    <p>{{ PC::text('doctors.hero.text') }}</p>
    <div style="position:relative;margin-top:26px;max-width:570px">
      <div class="search-shell">
        <svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-search"></use></svg>
        <label class="sr-only" for="doctor-search">Search consultants</label>
        <input id="doctor-search" type="search" placeholder="{{ PC::text('doctors.search_placeholder') }}" autocomplete="off">
      </div>
    </div>
      </div>
    <figure class="ph-media reveal-img">
      <x-media slug="{{ PC::text('doctors.hero.media') }}" sizes="(max-width: 960px) 100vw, 46vw" alt="A consultant-led ward round" decoding="async" loading="lazy" />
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
      <div><b>A note on this directory.</b> {{ PC::text('doctors.note') }}</div>
    </div>
  </div>
</section>

<section class="section section--sand">
  <div class="wrap feature feature--flip">
    <div class="feature-media reveal-img">
      <div class="shot shot--tall">
        <x-media slug="{{ PC::text('doctors.team.media') }}" sizes="(max-width: 960px) 100vw, 46vw" alt="A nurse caring for a newborn in the neonatal intensive care unit" decoding="async" loading="lazy" />
      </div>
      <div class="pill-stat"><b>{{ PC::text('doctors.team.pill.value') }}</b><span>{{ PC::text('doctors.team.pill.label') }}</span></div>
    </div>
    <div class="reveal">
      <span class="eyebrow">{{ PC::text('doctors.team.eyebrow') }}</span>
      <h2>{{ PC::text('doctors.team.title') }}</h2>
      <p class="lede">{{ PC::text('doctors.team.text') }}</p>
      <ul class="feature-list">
        @foreach (PC::items('doctors', 'team_points') as $p)
          <li><span class="f-ico"><svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-check"></use></svg></span><div><b>{{ $p->title }}</b> {{ $p->body }}</div></li>
        @endforeach
      </ul>
      <a class="btn btn--primary" href="appointments.html">{{ PC::text('doctors.team.button') }} <svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-arrow"></use></svg></a>
    </div>
  </div>
</section>
</main>
@endsection
