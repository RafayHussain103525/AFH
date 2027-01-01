<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
@yield('head')
<title>@yield('title', 'Admin') — Ali Fatima Hospital</title>
<link rel="icon" href="/assets/favicon.png" type="image/png">
<link rel="stylesheet" href="/css/base.css">
<link rel="stylesheet" href="/css/admin.css">
<link rel="stylesheet" href="/css/admin2.css">
</head>
<body class="admin-body">
<div class="admin-shell">
  <aside class="admin-side">
    <div class="brand">
      <img src="/assets/afh-logo.webp" alt="" width="38" height="38">
      <span class="brand-text"><b>AFH Console</b><span>Website &amp; Fatima Care AI</span></span>
    </div>
    <nav class="admin-nav" aria-label="Dashboard sections">
      <a href="/admin" class="{{ request()->is('admin') ? 'is-active' : '' }}">Overview</a>
      <a href="/admin/media" class="{{ request()->is('admin/media*') ? 'is-active' : '' }}">Media library</a>
      <a href="/admin/content" class="{{ request()->is('admin/content*') ? 'is-active' : '' }}">Page content</a>
      <a href="/admin/news" class="{{ request()->is('admin/news*') ? 'is-active' : '' }}">News &amp; events</a>
      <a href="/admin/knowledge" class="{{ request()->is('admin/knowledge*') ? 'is-active' : '' }}">Knowledge (PDF)</a>
      <a href="/admin/leads" class="{{ request()->is('admin/leads*') ? 'is-active' : '' }}">Leads</a>
      <a href="/admin/messages" class="{{ request()->is('admin/messages*') ? 'is-active' : '' }}">Conversations</a>
      <a href="/admin/evaluation" class="{{ request()->is('admin/evaluation*') ? 'is-active' : '' }}">Evaluation</a>
      <a href="/" target="_blank" rel="noopener">View website ↗</a>
    </nav>
    <div class="side-foot">
      <span class="who">Signed in as <b>{{ auth()->user()->username ?? auth()->user()->name }}</b></span>
      <form method="post" action="/admin/logout">@csrf<button type="submit">Sign out</button></form>
    </div>
  </aside>

  <main class="admin-main">
    <div class="admin-top">
      <div>
        <h1>@yield('heading', 'Overview')</h1>
        <p class="admin-msg">@yield('sub', '')</p>
      </div>
    </div>

    @if (session('ok'))
      <div class="flash flash--ok" role="status">{{ session('ok') }}</div>
    @endif
    @if ($errors->any())
      <div class="flash flash--err" role="alert">
        @foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach
      </div>
    @endif

    @yield('content')
  </main>
</div>
</body>
</html>
