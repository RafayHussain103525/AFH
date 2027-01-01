<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>Admin sign in — Ali Fatima Hospital</title>
<link rel="icon" href="/assets/favicon.png" type="image/png">
<link rel="stylesheet" href="/css/base.css">
<link rel="stylesheet" href="/css/admin.css">
</head>
<body class="admin-body">
<section class="admin-login">
  <div class="login-card">
    <div class="brand">
      <img src="/assets/afh-logo.webp" alt="Ali Fatima Hospital crest" width="46" height="46">
      <span class="brand-text"><b>Ali Fatima Hospital</b><span>Admin console</span></span>
    </div>
    <h1>Sign in</h1>
    <p>Manage pictures, page content and the chatbot knowledge base.</p>
    <form method="post" action="/admin/login" novalidate>
      @csrf
      <div class="field">
        <label for="username">Username</label>
        <input id="username" name="username" type="text" value="{{ old('username') }}" autocomplete="username" required maxlength="60" autofocus>
      </div>
      <div class="field">
        <label for="password">Password</label>
        <input id="password" name="password" type="password" autocomplete="current-password" required maxlength="200">
      </div>
      <button class="btn btn--primary btn--block" type="submit">Sign in</button>
    </form>
    @if ($errors->any())
      <p class="login-foot" role="alert" style="color:#c4121e">{{ $errors->first() }}</p>
    @endif
    <p class="login-foot">Access is restricted to hospital staff.</p>
  </div>
</section>
</body>
</html>
