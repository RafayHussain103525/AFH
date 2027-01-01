@extends('layouts.app')

@section('title', "Page not found — Ali Fatima Hospital")
@section('description', "Page not found")

@section('content')
<main id="main" class="section" style="min-height:60vh;display:grid;place-items:center;text-align:center">
  <div class="wrap" style="max-width:620px">
    <span class="eyebrow" style="justify-content:center">404</span>
    <h1 style="font-size:clamp(2rem,5vw,3rem)">That page has moved, or never existed.</h1>
    <p class="lede">The address you followed does not match a page on this site. Start from one of these instead — or call the hospital on <a href="tel:+924235459806">042-35459806</a>, any hour.</p>
    <div style="display:flex;gap:12px;justify-content:center;flex-wrap:wrap;margin-top:26px">
      <a class="btn btn--primary" href="appointments.html">Book an appointment</a>
      <a class="btn btn--ghost" href="departments.html">Departments</a>
      <a class="btn btn--ghost" href="doctors.html">Find a doctor</a>
      <a class="btn btn--ghost" href="contact.html">Contact</a>
    </div>
  </div>
</main>
@endsection
