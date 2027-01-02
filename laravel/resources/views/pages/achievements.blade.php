@extends('layouts.app')
@php use App\Features\Pages\Services\PageContent as PC; @endphp

@section('title', PC::text('achievements.meta.title'))
@section('description', PC::text('achievements.meta.description'))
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
    <span class="eyebrow">{{ PC::text('achievements.hero.eyebrow') }}</span>
    <h1>{{ PC::text('achievements.hero.title') }}</h1>
    <p>{{ PC::text('achievements.hero.text') }}</p>
      </div>
      <figure class="ph-media reveal-img">
      <x-media slug="{{ PC::text('achievements.hero.media') }}" sizes="(max-width: 960px) 100vw, 46vw" alt="Ali Fatima Hospital receiving a recognition award" decoding="async" loading="lazy" />
    </figure>
    </div>
  </section>

<section class="section">
  <div class="wrap">
    <div class="section-head reveal">
      <span class="eyebrow">{{ PC::text('achievements.certs.eyebrow') }}</span>
      <h2>{{ PC::text('achievements.certs.title') }}</h2>
      <p>{{ PC::text('achievements.certs.text') }}</p>
    </div>
    <div class="cert-band">
      @foreach (PC::items('achievements', 'certifications') as $cert)
        <figure class="cert-mark reveal">
          <x-media slug="{{ $cert->picture?->slug ?? 'cert-iso' }}" alt="{{ $cert->title }} mark" loading="lazy" decoding="async" />
          <figcaption><b>{{ $cert->title }}</b></figcaption>
        </figure>
      @endforeach
    </div>
  </div>
</section>

<section class="section section--dark" style="padding-block:clamp(48px,6vw,80px)">
  <div class="wrap">
    <div class="section-head reveal" style="max-width:640px">
      <span class="eyebrow">{{ PC::text('achievements.scale.eyebrow') }}</span>
      <h2>{{ PC::text('achievements.scale.title') }}</h2>
      <p style="color:#c9a9a2">{{ PC::text('achievements.scale.text') }}</p>
    </div>
    <div class="stat-band reveal">
      @foreach (PC::items('achievements', 'scale_stats') as $s)
        @php $suffix = $s->metaValue('suffix'); @endphp
        <div><b><span data-count="{{ preg_replace('/[^0-9.]/', '', $s->metaValue('value')) ?: '0' }}">{{ $s->metaValue('value') }}</span>@if ($suffix !== '')<em>{{ $suffix }}</em>@endif</b><span>{{ $s->title }}</span></div>
      @endforeach
    </div>
  </div>
</section>

<section class="section">
  <div class="wrap feature">
    <div class="reveal">
      <span class="eyebrow">{{ PC::text('achievements.award.eyebrow') }}</span>
      <h2>{{ PC::text('achievements.award.title') }}</h2>
      <p class="lede">{{ PC::text('achievements.award.lede') }}</p>
      <p>{{ PC::text('achievements.award.text') }}</p>
      <a class="btn btn--ghost" href="index.html#leadership">{{ PC::text('achievements.award.button') }} <svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-arrow"></use></svg></a>
    </div>
    <div class="reveal">
      <div class="visit-card" style="background:var(--blush);border-color:var(--crimson-200)">
        <span class="chip">{{ PC::text('achievements.award.chip') }}</span>
        <h3 style="margin:16px 0 10px">{{ PC::text('achievements.award.quote') }}</h3>
        <p style="font-size:.92rem;color:var(--ink-soft)">{{ PC::text('achievements.award.note') }}</p>
      </div>
    </div>
  </div>
</section>

<section class="section section--tint">
  <div class="wrap feature feature--flip">
    <div class="feature-media reveal-img">
      <div class="shot"><x-media slug="{{ PC::text('achievements.firsts.media') }}" sizes="(max-width: 960px) 100vw, 46vw" alt="A surgical team operating in one of the modular theatres" decoding="async" loading="lazy" /></div>
      <div class="pill-stat"><b>{{ PC::text('achievements.firsts.pill.value') }}</b><span>{{ PC::text('achievements.firsts.pill.label') }}</span></div>
    </div>
    <div class="reveal">
      <span class="eyebrow">{{ PC::text('achievements.firsts.eyebrow') }}</span>
      <h2>{{ PC::text('achievements.firsts.title') }}</h2>
      <div class="timeline" style="margin-top:22px">
        @foreach (PC::items('achievements', 'firsts') as $f)
          <div class="timeline-item"><time>{{ $f->metaValue('date') }}</time><b>{{ $f->title }}</b><p>{{ $f->body }}</p></div>
        @endforeach
      </div>
    </div>
  </div>
</section>

<section style="padding:0 0 clamp(26px,3.2vw,44px)">
  <div class="wrap">
    <div class="cta-band reveal">
      <div><h2>{{ PC::text('achievements.cta.title') }}</h2><p>{{ PC::text('achievements.cta.text') }}</p></div>
      <div class="cta-actions">
        <a class="btn btn--light" href="appointments.html">Book an appointment</a>
        <a class="btn" style="background:rgba(255,255,255,.14);border-color:rgba(255,255,255,.32)" href="tel:{{ PC::text('site.phone_href') }}"><svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-phone"></use></svg> {{ PC::text('site.phone') }}</a>
      </div>
    </div>
  </div>
</section>

<script>document.addEventListener("DOMContentLoaded",function(){document.querySelectorAll(".reveal,.reveal-img").forEach(function(el){el.classList.add("is-in")})});</script>
</main>
@endsection
