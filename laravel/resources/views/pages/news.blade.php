@extends('layouts.app')
@php use App\Features\Pages\Services\PageContent as PC; @endphp

@section('title', PC::text('news.meta.title'))
@section('description', PC::text('news.meta.description'))
@section('body_attrs', "")

@section('content')
<main id="main">
<section class="page-hero">

    <div class="wrap ph-grid">
      <div class="ph-copy">
<nav class="crumbs" aria-label="Breadcrumb">
      <a href="index.html">Home</a>
      <svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-arrow"></use></svg>
      <span aria-current="page">News & Events</span>
    </nav>
    <span class="eyebrow">{{ PC::text('news.hero.eyebrow') }}</span>
    <h1>{{ PC::text('news.hero.title') }}</h1>
    <p>{{ PC::text('news.hero.text') }}</p>
      </div>
      <figure class="ph-media reveal-img">
      <x-media slug="{{ PC::text('news.hero.media') }}" sizes="(max-width: 960px) 100vw, 46vw" alt="A doctor examining a patient at a free community medical camp" decoding="async" loading="lazy" />
    </figure>
    </div>
  </section>

<section class="section">
  <div class="wrap">
    <div class="news-grid" style="grid-template-columns:repeat(3,1fr)">
      @foreach ($news as $n)
      <article class="news-card reveal">
        <div class="n-img">
          @if (! empty($n['img']))
          <img src="{{ $n['img']['src'] }}" srcset="{{ $n['img']['srcset'] }}" sizes="(max-width: 620px) 100vw, (max-width: 1000px) 50vw, 32vw" alt="{{ $n['title'] }}" loading="lazy" decoding="async" width="{{ $n['img']['w'] }}" height="{{ $n['img']['h'] }}">
          @else
          <x-media slug="hospital" sizes="(max-width: 620px) 100vw, (max-width: 1000px) 50vw, 32vw" alt="{{ $n['title'] }}" loading="lazy" decoding="async" />
          @endif
        </div>
        <div class="n-body">
          <span class="n-meta">{{ $n['tag'] }}</span>
          <h3>{{ $n['title'] }}</h3>
          <p>{{ $n['text'] }}</p>
          <a class="link-arrow" href="about.html#milestones">Read the story <svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-arrow"></use></svg></a>
        </div>
      </article>
      @endforeach
    </div>
  </div>
</section>

<section class="section section--tint">
  <div class="wrap">
    <div class="section-head reveal">
      <span class="eyebrow">{{ PC::text('news.programmes.eyebrow') }}</span>
      <h2>{{ PC::text('news.programmes.title') }}</h2>
    </div>
    <div class="tile-row">
      @foreach (PC::items('news', 'programmes') as $p)
        <article class="tile reveal"><h3>{{ $p->title }}</h3><p style="font-size:.9rem;color:var(--muted);margin:0">{{ $p->body }}</p></article>
      @endforeach
    </div>
    <div class="notice" style="margin-top:24px">
      <svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-yt"></use></svg>
      <div><b>{{ PC::text('news.notice.title') }}</b> {{ PC::text('news.notice.text') }} <a href="https://www.youtube.com/@afhpkofficial" target="_blank" rel="noopener">YouTube (@afhpkofficial)</a>.</div>
    </div>
  </div>
</section>

<section style="padding:0 0 clamp(26px,3.2vw,44px)">
  <div class="wrap">
    <div class="cta-band reveal">
      <div><h2>{{ PC::text('news.cta.title') }}</h2><p>{{ PC::text('news.cta.text') }}</p></div>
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
