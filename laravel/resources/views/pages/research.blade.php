@extends('layouts.app')
@php use App\Features\Pages\Services\PageContent as PC; @endphp

@section('title', PC::text('research.meta.title'))
@section('description', PC::text('research.meta.description'))
@section('body_attrs', "")

@section('content')
<main id="main">
<section class="page-hero">

    <div class="wrap ph-grid">
      <div class="ph-copy">
<nav class="crumbs" aria-label="Breadcrumb">
      <a href="index.html">Home</a>
      <svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-arrow"></use></svg>
      <span aria-current="page">Research</span>
    </nav>
    <span class="eyebrow">{{ PC::text('research.hero.eyebrow') }}</span>
    <h1>{{ PC::text('research.hero.title') }}</h1>
    <p>{{ PC::text('research.hero.text') }}</p>
      </div>
      <figure class="ph-media reveal-img">
      <x-media slug="{{ PC::text('research.hero.media') }}" sizes="(max-width: 960px) 100vw, 46vw" alt="The MRI suite at Ali Fatima Hospital" decoding="async" loading="lazy" />
    </figure>
    </div>
  </section>

<section class="section">
  <div class="wrap grid-2">
    <div class="reveal">
      <span class="eyebrow">{{ PC::text('research.baseline.eyebrow') }}</span>
      <h2>{{ PC::text('research.baseline.title') }}</h2>
      <p>{{ PC::text('research.baseline.text') }}</p>
      <div class="notice" style="margin-top:20px">
        <svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-doc"></use></svg>
        <div><b>{{ PC::text('research.baseline.office_title') }}</b> {{ PC::text('research.baseline.office_text') }}</div>
      </div>
    </div>
    <div class="reveal">
      <div class="tile-row" style="grid-template-columns:1fr 1fr">
        @foreach (PC::items('research', 'research_facts') as $f)
          <div class="tile"><b>{{ $f->metaValue('value') }}</b><span>{{ $f->title }}</span></div>
        @endforeach
      </div>
    </div>
  </div>
</section>

<section class="section section--tint">
  <div class="wrap">
    <div class="section-head reveal">
      <span class="eyebrow">{{ PC::text('research.published.eyebrow') }}</span>
      <h2>{{ PC::text('research.published.title') }}</h2>
    </div>
    <div class="panel reveal" style="background:#fff;border:1px solid var(--line);border-radius:16px;overflow:hidden">
      <div class="table-wrap">
        <table class="data" style="width:100%;border-collapse:collapse;font-size:.9rem">
          <thead>
            <tr>
              <th style="text-align:left;padding:12px 18px;background:#fbf7f4;border-bottom:1px solid var(--line);font-size:.7rem;letter-spacing:.1em;text-transform:uppercase;color:var(--muted)">#</th>
              <th style="text-align:left;padding:12px 18px;background:#fbf7f4;border-bottom:1px solid var(--line);font-size:.7rem;letter-spacing:.1em;text-transform:uppercase;color:var(--muted)">Title</th>
              <th style="text-align:left;padding:12px 18px;background:#fbf7f4;border-bottom:1px solid var(--line);font-size:.7rem;letter-spacing:.1em;text-transform:uppercase;color:var(--muted)">Department</th>
              <th style="text-align:left;padding:12px 18px;background:#fbf7f4;border-bottom:1px solid var(--line);font-size:.7rem;letter-spacing:.1em;text-transform:uppercase;color:var(--muted)">Author</th>
              <th style="text-align:left;padding:12px 18px;background:#fbf7f4;border-bottom:1px solid var(--line);font-size:.7rem;letter-spacing:.1em;text-transform:uppercase;color:var(--muted)">Year</th>
            </tr>
          </thead>
          <tbody>
            @foreach (PC::items('research', 'publications') as $pub)
            <tr>
              <td style="padding:16px 18px;border-bottom:1px solid var(--line)">{{ $loop->iteration }}</td>
              <td style="padding:16px 18px;border-bottom:1px solid var(--line)"><b>{{ $pub->title }}</b>@if ($pub->body)<br><span style="color:var(--muted);font-size:.82rem">{{ $pub->body }}</span>@endif</td>
              <td style="padding:16px 18px;border-bottom:1px solid var(--line)">{{ $pub->subtitle }}</td>
              <td style="padding:16px 18px;border-bottom:1px solid var(--line)">{{ $pub->metaValue('author') }}</td>
              <td style="padding:16px 18px;border-bottom:1px solid var(--line)">{{ $pub->metaValue('year') }}</td>
            </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </div>
    <p style="font-size:.82rem;color:var(--muted);margin-top:14px">{{ PC::text('research.published.note') }}</p>
  </div>
</section>

<section class="section">
  <div class="wrap feature">
    <div class="reveal">
      <span class="eyebrow">{{ PC::text('research.cpc.eyebrow') }}</span>
      <h2>{{ PC::text('research.cpc.title') }}</h2>
      <p class="lede">{{ PC::text('research.cpc.text') }}</p>
      <ul class="feature-list">
        @foreach (PC::items('research', 'cpc_points') as $p)
          <li><span class="f-ico"><svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-check"></use></svg></span><div><b>{{ $p->title }}</b> {{ $p->body }}</div></li>
        @endforeach
      </ul>
      <a class="btn btn--ghost" href="https://www.youtube.com/@afhpkofficial" target="_blank" rel="noopener">{{ PC::text('research.cpc.button') }} <svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-arrow"></use></svg></a>
    </div>
          <div class="feature-media reveal-img">
      <div class="shot"><x-media slug="{{ PC::text('research.cpc.media') }}" sizes="(max-width: 960px) 100vw, 46vw" alt="Clinicians reviewing a case together" decoding="async" loading="lazy" /></div>
      <div class="pill-stat"><b>{{ PC::text('research.cpc.pill.value') }}</b><span>{{ PC::text('research.cpc.pill.label') }}</span></div>
    </div>
  </div>
</section>

<section class="section section--tint">
  <div class="wrap">
    <div class="section-head reveal">
      <span class="eyebrow">{{ PC::text('research.partners.eyebrow') }}</span>
      <h2>{{ PC::text('research.partners.title') }}</h2>
      <p>{{ PC::text('research.partners.text') }}</p>
    </div>
    <div class="dept-grid">
      @foreach (PC::items('research', 'partners') as $p)
        <article class="dept-card reveal">
          <span class="s-ico"><svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#{{ $p->metaValue('icon', 'i-lab') }}"></use></svg></span>
          <div><b>{{ $p->title }}</b><p>{{ $p->body }}</p></div>
        </article>
      @endforeach
    </div>
  </div>
</section>

<section style="padding:0 0 clamp(26px,3.2vw,44px)">
  <div class="wrap">
    <div class="cta-band reveal">
      <div><h2>{{ PC::text('research.cta.title') }}</h2><p>{{ PC::text('research.cta.text') }}</p></div>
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
