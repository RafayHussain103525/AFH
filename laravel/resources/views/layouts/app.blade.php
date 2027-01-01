<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('title')</title>
<meta name="description" content="@yield('description')">
<meta name="theme-color" content="#850e12">
<meta name="csrf-token" content="{{ csrf_token() }}">
<link rel="icon" href="/assets/favicon.png" type="image/png">
<link rel="stylesheet" href="/css/lqip.css">
<link rel="stylesheet" href="/css/base.css">
<link rel="stylesheet" href="/css/home.css">
<link rel="stylesheet" href="/css/pages.css">
<link rel="stylesheet" href="/css/chat.css">
<link rel="stylesheet" href="/css/fit.css">
<link rel="stylesheet" href="/css/responsive.css">
@yield('head')
</head>
<body@yield('body_attrs')>
<a class="skip-link" href="#main">Skip to content</a>
@include('partials.header', ['current' => $current ?? ''])
@yield('content')
@include('partials.footer')
<script src="/js/site-data.js"></script>
<script src="/js/site.js"></script>
@yield('scripts')
</body>
</html>
