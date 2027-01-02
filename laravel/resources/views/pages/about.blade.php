@extends('layouts.app')
@php use App\Features\Pages\Services\PageContent as PC; @endphp

@section('title', PC::text('about.meta.title'))
@section('description', PC::text('about.meta.description'))
@section('body_attrs', "")

@section('content')
<main id="main">
<section class="page-hero">

    <div class="wrap ph-grid">
      <div class="ph-copy">
<nav class="crumbs" aria-label="Breadcrumb">
      <a href="index.html">Home</a>
      <svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-arrow"></use></svg>
      <span aria-current="page">About</span>
    </nav>
    <span class="eyebrow">{{ PC::text('about.hero.eyebrow') }}</span>
    <h1>{{ PC::text('about.hero.title') }}</h1>
    <p>{{ PC::text('about.hero.text') }}</p>
      </div>
    <figure class="ph-media reveal-img">
      <x-media slug="{{ PC::text('about.hero.media') }}" sizes="(max-width: 960px) 100vw, 46vw" alt="Clinicians reviewing a patient&#x27;s imaging together" decoding="async" loading="lazy" />
    </figure>
  </div>
  </section>

<section class="section">
  <div class="wrap feature">
    <div class="reveal">
      <span class="eyebrow">{{ PC::text('about.mission.eyebrow') }}</span>
      <h2>{{ PC::text('about.mission.title') }}</h2>
      <blockquote style="margin:1.4em 0;padding:20px 24px;border-left:3px solid var(--crimson);background:var(--blush);border-radius:0 16px 16px 0;font-family:var(--serif);color:var(--maroon-900)">
        {{ PC::text('about.mission.quote') }}
      </blockquote>
      <p class="lede">{{ PC::text('about.mission.lede') }}</p>
      <ul class="feature-list">
        @foreach (PC::items('about', 'mission_points') as $p)
          <li><span class="f-ico"><svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-check"></use></svg></span><div><b>{{ $p->title }}</b> — {{ $p->body }}</div></li>
        @endforeach
      </ul>
    </div>
    <div class="feature-media reveal-img">
      <div class="shot">
        <x-media slug="{{ PC::text('about.picture') }}" sizes="(max-width: 960px) 100vw, 46vw" alt="Ali Fatima Hospital on Raiwind Road, Lahore, seen across the front lawn" decoding="async" loading="lazy" />
      </div>
      <div class="pill-stat"><b>{{ PC::text('about.stat1.value') }}</b><span>{{ PC::text('about.stat1.label') }}</span></div>
    </div>
  </div>
</section>

<section class="section" id="charity">
  <div class="wrap feature feature--flip">
    <div class="feature-media reveal-img">
      <div class="shot">
        <x-media slug="{{ PC::text('about.charity.media') }}" sizes="(max-width: 960px) 100vw, 46vw" alt="A doctor examining a child during a free community medical camp" decoding="async" loading="lazy" />
      </div>
      <div class="pill-stat"><b>{{ PC::text('about.stat2.value') }}</b><span>{{ PC::text('about.stat2.label') }}</span></div>
    </div>
    <div class="reveal">
      <span class="eyebrow">{{ PC::text('about.charity.eyebrow') }}</span>
      <h2>{{ PC::text('about.charity.title') }}</h2>
      <p>{{ PC::text('about.charity.body1') }}</p>
      <p>{{ PC::text('about.charity.body2') }}</p>
      <div class="tile-row" style="margin:24px 0">
        @foreach (PC::items('about', 'charity_tiles') as $t)
          <div class="tile"><b>{{ $t->metaValue('value') }}</b><span>{{ $t->title }}</span></div>
        @endforeach
      </div>
      <a class="btn btn--primary" href="contact.html">{{ PC::text('about.charity.button') }} <svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-arrow"></use></svg></a>
    </div>
  </div>
</section>

<section class="section section--tint" id="academics">
  <div class="wrap">
    <div class="section-head reveal">
      <span class="eyebrow">{{ PC::text('about.academics.eyebrow') }}</span>
      <h2>{{ PC::text('about.academics.title') }}</h2>
      <p>{{ PC::text('about.academics.text') }}</p>
    </div>
    <div class="tile-row">
      @foreach (PC::items('about', 'academic_tiles') as $t)
        <article class="tile reveal">
          <b>{{ $t->title }}</b>
          <span>{{ $t->body }}</span>
        </article>
      @endforeach
    </div>
    <div class="notice" style="margin-top:24px">
      <svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-check"></use></svg>
      <div><b>{{ PC::text('about.academics.notice_title') }}</b> {{ PC::text('about.academics.notice') }}</div>
    </div>
  </div>
</section>

<section class="section" id="milestones">
  <div class="wrap">
    <div class="milestone-head">
      <div class="reveal">
        <span class="eyebrow">{{ PC::text('about.milestones.eyebrow') }}</span>
        <h2>{{ PC::text('about.milestones.title') }}</h2>
        <p class="lede">{{ PC::text('about.milestones.text') }}</p>
        <div class="cert-chips" aria-label="Certifications and licences">
          @foreach (PC::titles('achievements', 'certifications') as $i => $cert)
            <span>@if ($i === 0)<b>{{ $cert }}</b>@else{{ $cert }}@endif</span>
          @endforeach
        </div>
      </div>
    </div>

    <div class="era-timeline">
      @foreach (PC::items('about', 'timeline') as $i => $ev)
        <div class="era">
          @if ($i % 2 === 0)
            <div class="era-card reveal">
              <time>{{ $ev->metaValue('date') }}</time>
              <b>{{ $ev->title }}</b>
              <p>{{ $ev->body }}</p>
            </div>
            <span class="era-dot" aria-hidden="true"></span>
          @else
            <span class="era-dot" aria-hidden="true"></span>
            <div class="era-card reveal">
              <time>{{ $ev->metaValue('date') }}</time>
              <b>{{ $ev->title }}</b>
              <p>{{ $ev->body }}</p>
            </div>
          @endif
        </div>
      @endforeach
    </div>
  </div>
</section>

<section style="padding:0 0 clamp(26px,3.2vw,44px)">
  <div class="wrap">
    <div class="cta-band reveal">
      <div>
        <h2>{{ PC::text('about.cta.title') }}</h2>
        <p>{{ PC::text('about.cta.text') }}</p>
      </div>
      <div class="cta-actions">
        <a class="btn btn--light" href="appointments.html">Book an appointment</a>
        <a class="btn" style="background:rgba(255,255,255,.14);border-color:rgba(255,255,255,.32)" href="contact.html">Contact &amp; directions</a>
      </div>
    </div>
  </div>
</section>
</main>
@endsection
