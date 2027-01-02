@extends('layouts.app')
@php use App\Features\Pages\Services\PageContent as PC; @endphp

@section('title', PC::text('contact.meta.title'))
@section('description', PC::text('contact.meta.description'))
@section('body_attrs', "")

@section('content')
<main id="main">
<section class="page-hero">

    <div class="wrap ph-grid">
      <div class="ph-copy">
<nav class="crumbs" aria-label="Breadcrumb">
      <a href="index.html">Home</a>
      <svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-arrow"></use></svg>
      <span aria-current="page">Patient care</span>
    </nav>
    <span class="eyebrow">{{ PC::text('contact.hero.eyebrow') }}</span>
    <h1>{{ PC::text('contact.hero.title') }}</h1>
    <p>{{ PC::text('contact.hero.text') }}</p>
      </div>
    <figure class="ph-media reveal-img">
      <x-media slug="{{ PC::text('contact.hero.media') }}" sizes="(max-width: 960px) 100vw, 46vw" alt="Ali Fatima Hospital on Raiwind Road, Lahore, seen across the front lawn" decoding="async" loading="lazy" />
    </figure>
  </div>
  </section>

<section class="section">
  <div class="wrap visit-grid">
    <div class="reveal">
      <div class="visit-card">
        <h2 style="font-size:1.35rem">{{ PC::text('contact.reach.title') }}</h2>
        <div class="visit-list">
          <div class="visit-row">
            <span class="v-ico"><svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-pin"></use></svg></span>
            <div><b>Address</b><span>{{ PC::text('site.address') }}</span></div>
          </div>
          <div class="visit-row">
            <span class="v-ico"><svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-phone"></use></svg></span>
            <div><b>Telephone</b><a href="tel:{{ PC::text('site.phone_href') }}">{{ PC::text('site.phone') }}</a> · <a href="tel:{{ PC::text('site.phone_alt_href') }}">{{ PC::text('site.phone_alt') }}</a></div>
          </div>
          <div class="visit-row">
            <span class="v-ico"><svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-doc"></use></svg></span>
            <div><b>Email</b><a href="mailto:{{ PC::text('site.email') }}">{{ PC::text('site.email') }}</a></div>
          </div>
          <div class="visit-row">
            <span class="v-ico"><svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-clock"></use></svg></span>
            <div><b>Opening hours</b><span>{{ PC::text('site.hours') }}</span></div>
          </div>
          <div class="visit-row">
            <span class="v-ico"><svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-alert"></use></svg></span>
            <div><b>Emergency</b><span>Walk in at any hour, or call <a href="tel:1122">1122</a> for ambulance services</span></div>
          </div>
        </div>
        <a class="btn btn--primary btn--block" href="{{ PC::text('site.maps') }}" target="_blank" rel="noopener">Open in maps <svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-pin"></use></svg></a>
      </div>
    </div>

    <div class="reveal">
      <div class="form-shell">
        <h2 style="font-size:1.35rem;margin-bottom:6px">{{ PC::text('contact.form.title') }}</h2>
        <p style="color:var(--muted);font-size:.9rem;margin-bottom:22px">{{ PC::text('contact.form.text') }}</p>
        <form data-lead-form data-source="contact" novalidate>
          <div class="form-grid">
            <div class="field">
              <label for="c-name">Name <span class="req">*</span></label>
              <input id="c-name" name="name" type="text" autocomplete="name" required>
            </div>
            <div class="field">
              <label for="c-phone">Phone <span class="req">*</span></label>
              <input id="c-phone" name="phone" type="tel" autocomplete="tel">
            </div>
            <div class="field field--full">
              <label for="c-email">Email</label>
              <input id="c-email" name="email" type="email" autocomplete="email">
            </div>
            <div class="field field--full">
              <label for="c-subject">Subject</label>
              <input id="c-subject" name="subject" type="text" placeholder="e.g. OPD timing, report collection">
            </div>
            <div class="field field--full">
              <label for="c-message">Message</label>
              <textarea id="c-message" name="message" placeholder="How can we help?"></textarea>
            </div>
          </div>
          <button class="btn btn--primary btn--block" type="submit" style="margin-top:20px">Send message <svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-send"></use></svg></button>
          <p class="form-note">Please do not send medical records or urgent requests through this form. Call <a href="tel:{{ PC::text('site.phone_href') }}">{{ PC::text('site.phone') }}</a> instead.</p>
          <div class="form-status" role="status" aria-live="polite"></div>
        </form>
      </div>
    </div>
  </div>
</section>

<section class="section section--tint" id="visiting">
  <div class="wrap">
    <div class="section-head reveal">
      <span class="eyebrow">{{ PC::text('contact.visiting.eyebrow') }}</span>
      <h2>{{ PC::text('contact.visiting.title') }}</h2>
      <p>{{ PC::text('contact.visiting.text') }}</p>
    </div>
    <div class="tile-row">
      @foreach (PC::items('contact', 'visiting_tiles') as $tile)
        <article class="tile reveal"@if ($tile->metaValue('slug')) id="{{ $tile->metaValue('slug') }}"@endif>
          <h3>{{ $tile->title }}</h3>
          <p style="font-size:.9rem;color:var(--muted)">{{ $tile->body }}</p>
        </article>
      @endforeach
    </div>
    <div class="notice" style="margin-top:24px">
      <svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-alert"></use></svg>
      <div><b>{{ PC::text('contact.notice.title') }}</b> {{ PC::text('contact.notice.text') }}</div>
    </div>
  </div>
</section>

<section class="section">
  <div class="wrap">
    <div class="section-head reveal">
      <span class="eyebrow">{{ PC::text('contact.here.eyebrow') }}</span>
      <h2>{{ PC::text('contact.here.title') }}</h2>
    </div>
    <div class="map-shell reveal-img" style="min-height:340px">
      <x-media slug="{{ PC::text('contact.here.media') }}" sizes="(max-width: 1100px) 100vw, 48vw" alt="The hospital building at dusk" decoding="async" loading="lazy" />
      <div class="map-overlay">
        <b>{{ PC::text('contact.here.map_title') }}</b>
        <p>{{ PC::text('contact.here.map_text') }}</p>
        <a class="btn btn--primary btn--sm" href="{{ PC::text('site.maps') }}" target="_blank" rel="noopener">Get directions</a>
      </div>
    </div>
  </div>
</section>
</main>
@endsection
