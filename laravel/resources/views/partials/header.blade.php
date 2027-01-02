@php use App\Features\Pages\Services\PageContent as PC; @endphp
<div class="topbar">
  <div class="wrap topbar-inner">
    <a class="emg" href="tel:1122"><span class="dot" aria-hidden="true"></span> Emergency, 24/7 — call 1122</a>
    <div class="topbar-right">
      <a class="topbar-link" href="tel:{{ PC::text('site.phone_href') }}"><svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-phone"></use></svg> {{ PC::text('site.phone') }}</a>
      <span class="sep hide-sm" aria-hidden="true"></span>
      <a class="topbar-link hide-sm" href="mailto:{{ PC::text('site.email') }}"><svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-doc"></use></svg> {{ PC::text('site.email') }}</a>
      <span class="sep hide-sm" aria-hidden="true"></span>
      <a class="topbar-link" href="contact.html"@if(($current ?? "") === "contact") aria-current="page"@endif><svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-pin"></use></svg> Raiwind Road, Lahore</a>
    </div>
  </div>
</div>

<!-- ============ header ============ -->
<header class="header">
  <div class="wrap header-inner">
    <a class="brand" href="index.html" aria-label="Ali Fatima Hospital — home">
      <img src="/assets/afh-logo.webp" alt="Ali Fatima Hospital crest" width="46" height="46">
      <span class="brand-text"><b>Ali Fatima Hospital</b><span>Lahore · Since the Madinah Foundation</span></span>
    </a>
    <nav class="nav" aria-label="Primary">
      <ul class="nav-list">
        <li><a href="index.html"@if(($current ?? "") === "index") aria-current="page"@endif>Home</a></li>
        <li><a href="about.html"@if(($current ?? "") === "about") aria-current="page"@endif>About Us</a></li>
        <li><a href="departments.html"@if(($current ?? "") === "departments") aria-current="page"@endif>Departments</a></li>
        <li><a href="doctors.html"@if(($current ?? "") === "doctors") aria-current="page"@endif>Our Team</a></li>
        <li><a href="research.html"@if(($current ?? "") === "research") aria-current="page"@endif>Research</a></li>
        <li><a href="achievements.html"@if(($current ?? "") === "achievements") aria-current="page"@endif>Achievements &amp; Awards</a></li>
        <li><a href="news.html"@if(($current ?? "") === "news") aria-current="page"@endif>News &amp; Events</a></li>
        <li><a href="blog.html"@if(($current ?? "") === "blog") aria-current="page"@endif>Blog</a></li>
        <li><a href="contact.html"@if(($current ?? "") === "contact") aria-current="page"@endif>Contact</a></li>
      </ul>
    </nav>
    <div class="header-actions">
      <a class="btn btn--ghost btn--icon" href="tel:{{ PC::text('site.phone_href') }}" aria-label="Call the hospital"><svg class="ico" aria-hidden="true"><use href="/assets/icons.svg?v=2#i-phone"></use></svg></a>
      <a class="btn btn--primary" href="appointments.html"@if(($current ?? "") === "appointments") aria-current="page"@endif>Book an appointment</a>
      <button class="burger" aria-label="Open menu" aria-expanded="false" aria-controls="mobile-nav"><span></span><span></span><span></span></button>
    </div>
  </div>
  <div class="mobile-nav" id="mobile-nav">
    <div class="wrap">
      <ul>
        <li><a href="index.html"@if(($current ?? "") === "index") aria-current="page"@endif>Home</a></li>
        <li><a href="about.html"@if(($current ?? "") === "about") aria-current="page"@endif>About Us</a></li>
        <li><a href="departments.html"@if(($current ?? "") === "departments") aria-current="page"@endif>Departments</a></li>
        <li><a href="doctors.html"@if(($current ?? "") === "doctors") aria-current="page"@endif>Our Team</a></li>
        <li><a href="research.html"@if(($current ?? "") === "research") aria-current="page"@endif>Research</a></li>
        <li><a href="achievements.html"@if(($current ?? "") === "achievements") aria-current="page"@endif>Achievements &amp; Awards</a></li>
        <li><a href="news.html"@if(($current ?? "") === "news") aria-current="page"@endif>News &amp; Events</a></li>
        <li><a href="blog.html"@if(($current ?? "") === "blog") aria-current="page"@endif>Blog</a></li>
        <li><a href="contact.html"@if(($current ?? "") === "contact") aria-current="page"@endif>Contact</a></li>
      </ul>
      <a class="btn btn--primary btn--block" href="appointments.html"@if(($current ?? "") === "appointments") aria-current="page"@endif>Book an appointment</a>
    </div>
  </div>
</header>
