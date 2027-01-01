@extends('layouts.app')

@section('title', "News & Events — Ali Fatima Hospital Lahore")
@section('description', "News, awareness campaigns and events at Ali Fatima Hospital Lahore: dialysis day, breast cancer awareness, dengue drive, neurosurgery launch and academic workshops.")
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
    <span class="eyebrow">News &amp; events</span>
    <h1>What the hospital is doing, and where.</h1>
    <p>Clinics, camps, seminars and media coverage — the public record of a hospital that spends as much time in the community as it does in theatre.</p>
      </div>
      <figure class="ph-media reveal-img">
      <x-media slug="charity-faces" sizes="(max-width: 960px) 100vw, 46vw" alt="A doctor examining a patient at a free community medical camp" decoding="async" loading="lazy" />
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
      <span class="eyebrow">Recurring programmes</span>
      <h2>Not one-off events.</h2>
    </div>
    <div class="tile-row">
      <article class="tile reveal"><h3>Monthly clinicopathological conference</h3><p style="font-size:.9rem;color:var(--muted);margin:0">Case review across medicine, surgery, radiology and laboratory — published on the hospital channel.</p></article>
      <article class="tile reveal"><h3>Community camps</h3><p style="font-size:.9rem;color:var(--muted);margin:0">Free physical therapy and screening camps with GIU's allied-health departments.</p></article>
      <article class="tile reveal"><h3>Awareness calendar</h3><p style="font-size:.9rem;color:var(--muted);margin:0">Dialysis Day, World AIDS Day, breast cancer and dengue campaigns, each with media coverage.</p></article>
    </div>
    <div class="notice" style="margin-top:24px">
      <svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-yt"></use></svg>
      <div><b>Watch the coverage.</b> The hospital publishes department films, awareness packages and the Medical Superintendent's briefings on <a href="https://www.youtube.com/@afhpkofficial" target="_blank" rel="noopener">YouTube (@afhpkofficial)</a>.</div>
    </div>
  </div>
</section>

<section style="padding:0 0 clamp(26px,3.2vw,44px)">
  <div class="wrap">
    <div class="cta-band reveal">
      <div><h2>Come to the next one.</h2><p>Ask the front desk about upcoming camps and awareness sessions, or book an appointment today.</p></div>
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
