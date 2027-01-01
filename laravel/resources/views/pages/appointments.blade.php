@extends('layouts.app')

@section('title', "Book an Appointment — Ali Fatima Hospital Lahore")
@section('description', "Request an OPD appointment at Ali Fatima Hospital, Raiwind Road Lahore. Tell us the department and the day that suits you — our team confirms by phone.")
@section('body_attrs', "")

@section('content')
<main id="main">
<section class="page-hero">
  
    <div class="wrap ph-grid">
      <div class="ph-copy">
<nav class="crumbs" aria-label="Breadcrumb">
      <a href="index.html">Home</a>
      <svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-arrow"></use></svg>
      <span aria-current="page">Appointments</span>
    </nav>
    <span class="eyebrow">OPD &amp; appointments</span>
    <h1>Request a slot. We will do the calling.</h1>
    <p>Tell us who you need to see and when suits you. Our front desk confirms the day, the consultant and the OPD room by phone. For anything urgent, please come straight to the Emergency Department — it is open 24 hours.</p>
      </div>
    <figure class="ph-media reveal-img">
      <x-media slug="lab-tech" sizes="(max-width: 960px) 100vw, 46vw" alt="A laboratory technologist operating a centrifuge" decoding="async" loading="lazy" />
    </figure>
  </div>
  </section>

<section class="section">
  <div class="wrap" style="display:grid;grid-template-columns:1.15fr .85fr;gap:clamp(24px,4vw,54px);align-items:start" id="appt-layout">
    <div class="form-shell reveal">
      <h2 style="font-size:1.5rem;margin-bottom:6px">Appointment request</h2>
      <p style="color:var(--muted);font-size:.9rem;margin-bottom:24px">Fields marked <span style="color:var(--crimson)">*</span> are required.</p>

      <form data-lead-form data-source="appointment" data-prefill-doctor="true" novalidate>
        <div class="form-grid">
          <div class="field">
            <label for="name">Full name <span class="req">*</span></label>
            <input id="name" name="name" type="text" autocomplete="name" required placeholder="e.g. Ayesha Khan">
          </div>
          <div class="field">
            <label for="phone">Phone <span class="req">*</span></label>
            <input id="phone" name="phone" type="tel" autocomplete="tel" placeholder="03xx-xxxxxxx">
          </div>
          <div class="field">
            <label for="email">Email</label>
            <input id="email" name="email" type="email" autocomplete="email" placeholder="you@example.com">
          </div>
          <div class="field">
            <label for="department">Department</label>
            <select id="department" name="department">
              <option value="">I am not sure — please advise</option>
            </select>
          </div>
          <div class="field">
            <label for="doctor">Preferred consultant</label>
            <input id="doctor" name="doctor" type="text" placeholder="Optional — or leave blank">
          </div>
          <div class="field">
            <label for="preferred">Preferred day</label>
            <input id="preferred" name="preferred" type="date">
          </div>
          <div class="field field--full">
            <label for="message">What is the concern?</label>
            <textarea id="message" name="message" placeholder="Briefly describe the symptoms or the reason for the visit. Please do not share sensitive medical records here."></textarea>
          </div>
        </div>
        <button class="btn btn--primary btn--block" type="submit" style="margin-top:20px">Send request <svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-send"></use></svg></button>
        <p class="form-note">This form sends a request, not a confirmed booking. If you need urgent help, call <a href="tel:1122">1122</a> or come to the emergency department. Your details are used only to arrange your care.</p>
        <div class="form-status" role="status" aria-live="polite"></div>
      </form>
    </div>

    <aside class="reveal">
      <div class="visit-card">
        <h3 style="font-size:1.1rem">How it works</h3>
        <div class="timeline" style="margin-top:18px">
          <div class="timeline-item">
            <b>1. You send the request</b>
            <p>Name, phone and the department you need. Under a minute.</p>
          </div>
          <div class="timeline-item">
            <b>2. Our desk calls you</b>
            <p>We confirm the consultant, the day and the OPD room, and tell you what to bring.</p>
          </div>
          <div class="timeline-item">
            <b>3. You come to OPD</b>
            <p>Bring your CNIC, any previous reports and a list of current medicines.</p>
          </div>
        </div>
        <div style="border-top:1px solid var(--line);padding-top:18px;margin-top:6px">
          <div class="visit-row" style="padding-top:0;border:0">
            <span class="v-ico"><svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-phone"></use></svg></span>
            <div><b>Prefer to call?</b><a href="tel:+924235459806">042-35459806</a></div>
          </div>
          <div class="visit-row" style="border:0;padding-bottom:0">
            <span class="v-ico"><svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-clock"></use></svg></span>
            <div><b>Hospital hours</b><span>Open 24 hours, 7 days</span></div>
          </div>
        </div>
      </div>

      <div class="notice" style="margin-top:16px">
        <svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-alert"></use></svg>
        <div><b>Emergency?</b> Do not wait for a callback. Come to the Emergency Department or call <a href="tel:1122">1122</a>.</div>
      </div>
    </aside>
  </div>
</section>

<section class="section section--tint">
  <div class="wrap">
    <div class="section-head reveal">
      <span class="eyebrow">Before you come</span>
      <h2>Questions patients ask before their first visit.</h2>
    </div>
    <div class="faq reveal">
      <details>
        <summary>Do I need an appointment for OPD?</summary>
        <div class="faq-body">An appointment saves you waiting time and guarantees a slot with the consultant you need. Walk-in patients are seen where capacity allows. Send a request above or call 042-35459806.</div>
      </details>
      <details>
        <summary>What should I bring?</summary>
        <div class="faq-body">Your CNIC, any previous prescriptions, lab reports or imaging films, and a written list of the medicines you take. If you are coming for a follow-up, bring the previous OPD slip.</div>
      </details>
      <details>
        <summary>Is there a fee?</summary>
        <div class="faq-body">Ali Fatima Hospital operates as a charitable institution under the Madinah Foundation and states that it provides free medical and health services to the underprivileged cross-section of society. Charges vary by service; the front desk will explain what applies to your visit before anything is done.</div>
      </details>
      <details>
        <summary>Can I choose my consultant?</summary>
        <div class="faq-body">Yes — add the consultant's name in the form, or ask for them when our desk calls. If they are not available on your preferred day, we will offer the nearest alternative in the same department.</div>
      </details>
      <details>
        <summary>How do I get my reports?</summary>
        <div class="faq-body">Reports are collected from the diagnostic desk at the hospital. See the <a href="contact.html#reports">patient care page</a> for what to bring, or ask Fatima Care AI.</div>
      </details>
    </div>
  </div>
</section>
</main>
@endsection

@section('scripts')
@verbatim
<script>
  (function () {
    var select = document.getElementById("department");
    if (select && window.SPECIALTIES) {
      window.SPECIALTIES.forEach(function (s) {
        var o = document.createElement("option");
        o.value = s.name; o.textContent = s.name;
        select.appendChild(o);
      });
      ["Emergency", "Radiology & Imaging", "Medical Laboratory", "Dialysis Unit"].forEach(function (n) {
        var o = document.createElement("option");
        o.value = n; o.textContent = n;
        select.appendChild(o);
      });
    }
    var doc = new URLSearchParams(location.search).get("doctor");
    if (doc) { var f = document.getElementById("doctor"); if (f) f.value = doc; }
  })();
</script>
<style>@media (max-width:980px){#appt-layout{grid-template-columns:1fr !important}}</style>
@endverbatim
@endsection
