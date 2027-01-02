@extends('layouts.app')
@php use App\Features\Pages\Services\PageContent as PC; @endphp

@section('title', PC::text('departments.meta.title'))
@section('description', PC::text('departments.meta.description'))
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
    <span class="eyebrow">{{ PC::text('departments.hero.eyebrow') }}</span>
    <h1>{{ PC::text('departments.hero.title') }}</h1>
    <p>{{ PC::text('departments.hero.text') }}</p>
      </div>
    <figure class="ph-media reveal-img">
      <x-media slug="{{ PC::text('departments.hero.media') }}" sizes="(max-width: 960px) 100vw, 46vw" alt="A surgical team operating in one of the modular theatres" decoding="async" loading="lazy" />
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
      <span class="eyebrow">{{ PC::text('departments.units.eyebrow') }}</span>
      <h2>{{ PC::text('departments.units.title') }}</h2>
      <p>{{ PC::text('departments.units.text') }}</p>
    </div>
    <div class="dept-grid" id="unit-grid"></div>
  </div>
</section>

<section class="section">
  <div class="wrap feature">
    <div class="reveal">
      <span class="eyebrow">{{ PC::text('departments.diag.eyebrow') }}</span>
      <h2>{{ PC::text('departments.diag.title') }}</h2>
      <p class="lede">{{ PC::text('departments.diag.text') }}</p>
      <ul class="feature-list">
        @foreach (PC::items('departments', 'diag_points') as $p)
          <li><span class="f-ico"><svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-check"></use></svg></span><div><b>{{ $p->title }}</b> — {{ $p->body }}</div></li>
        @endforeach
      </ul>
      <a class="btn btn--ghost" href="contact.html#reports">{{ PC::text('departments.diag.button') }} <svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-arrow"></use></svg></a>
    </div>
    <div class="feature-media reveal-img">
      <div class="shot">
        <x-media slug="{{ PC::text('departments.diag.media') }}" sizes="(max-width: 960px) 100vw, 46vw" alt="An MRI scanner suite in the radiology department" decoding="async" loading="lazy" />
      </div>
      <div class="pill-stat"><b>{{ PC::text('departments.diag.pill.value') }}</b><span>{{ PC::text('departments.diag.pill.label') }}</span></div>
    </div>
  </div>
</section>

<section style="padding:0 0 clamp(26px,3.2vw,44px)">
  <div class="wrap">
    <div class="cta-band reveal">
      <div>
        <h2>{{ PC::text('departments.cta.title') }}</h2>
        <p>{{ PC::text('departments.cta.text') }}</p>
      </div>
      <div class="cta-actions">
        <a class="btn btn--light" href="appointments.html">Book an appointment</a>
        <a class="btn" style="background:rgba(255,255,255,.14);border-color:rgba(255,255,255,.32)" href="tel:{{ PC::text('site.phone_href') }}"><svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-phone"></use></svg> Call the hospital</a>
      </div>
    </div>
  </div>
</section>
</main>
@endsection
