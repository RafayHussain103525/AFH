@extends('layouts.app')
@php
use App\Features\Pages\Services\PageContent as PC;
use Illuminate\Support\Str;
@endphp

@section('title', PC::text('blog.meta.title'))
@section('description', PC::text('blog.meta.description'))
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
    <span class="eyebrow">{{ PC::text('blog.hero.eyebrow') }}</span>
    <h1>{{ PC::text('blog.hero.title') }}</h1>
    <p>{{ PC::text('blog.hero.text') }}</p>
      </div>
      <figure class="ph-media reveal-img">
      <x-media slug="{{ PC::text('blog.hero.media') }}" sizes="(max-width: 960px) 100vw, 46vw" alt="A doctor examining a young patient" decoding="async" loading="lazy" />
    </figure>
    </div>
  </section>

<section class="section">
  <div class="wrap">
    <div class="news-grid" style="grid-template-columns:repeat(3,1fr)">
      @foreach (PC::items('blog', 'posts') as $post)
      <a class="news-card reveal" href="#{{ $post->metaValue('slug') ?: 'post-'.$post->id }}" style="text-decoration:none">
        <div class="n-body">
          <span class="n-meta">{{ $post->subtitle }}</span>
          <h3>{{ $post->title }}</h3>
          <p>{{ Str::limit($post->body, 150) }}</p>
          <span class="link-arrow" style="margin-top:auto;padding-top:8px;font-size:.83rem">Read <svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-arrow"></use></svg></span>
        </div>
      </a>
      @endforeach
    </div>
    <p style="font-size:.8rem;color:var(--muted);margin-top:20px">{{ PC::text('blog.note') }}</p>
  </div>
</section>

<section class="section section--tint">
  <div class="wrap">
    <div class="section-head reveal">
      <span class="eyebrow">{{ PC::text('blog.all.eyebrow') }}</span>
      <h2>{{ PC::text('blog.all.title') }}</h2>
    </div>
    <div class="prose" style="max-width:760px">
      @foreach (PC::items('blog', 'posts') as $post)
      <article id="{{ $post->metaValue('slug') ?: 'post-'.$post->id }}" style="margin-bottom:38px">
        <span class="eyebrow" style="margin-bottom:8px">{{ $post->subtitle }}</span>
        <h3 style="font-size:1.35rem">{{ $post->title }}</h3>
        <p>{{ $post->body }}</p>
      </article>
      @endforeach
      <div class="notice">
        <svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-alert"></use></svg>
        <div><b>{{ PC::text('blog.disclaimer.title') }}</b> {{ PC::text('blog.disclaimer.text') }}</div>
      </div>
    </div>
  </div>
</section>

<section style="padding:0 0 clamp(26px,3.2vw,44px)">
  <div class="wrap">
    <div class="cta-band reveal">
      <div><h2>{{ PC::text('blog.cta.title') }}</h2><p>{{ PC::text('blog.cta.text') }}</p></div>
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
