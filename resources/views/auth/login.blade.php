<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Sign in · {{ config('app.name') }}</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500&family=IBM+Plex+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="{{ asset('css/app.css') }}?v=9">
</head>
<body>
<div class="auth">
  <aside class="auth-side">
    <x-brand/>
    <p class="auth-quote">Every release, every collection, <span>accounted for.</span></p>
    <div class="auth-ledger" aria-hidden="true">
      <div><span>INST 04 / 12</span><b>{{ config('app.currency') }}4,833.33</b><span class="paid">PAID</span></div>
      <div><span>INST 05 / 12</span><b>{{ config('app.currency') }}4,833.33</b><span class="paid">PAID</span></div>
      <div><span>INST 06 / 12</span><b>{{ config('app.currency') }}4,833.33</b><span>DUE</span></div>
    </div>
  </aside>
  <main class="auth-main">
    <div class="auth-form">
      <h1>Sign in</h1>
      <p class="sub">Use your staff account to manage loans and payments.</p>
      @if($errors->any() && !$errors->has('email') && !$errors->has('password'))<div class="alert alert-error" role="alert">{{ $errors->first() }}</div>@endif
      <form method="POST" action="{{ url('login') }}" style="display:grid;gap:1.125rem">
        @csrf
        <x-field name="email" label="Email"><input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username"></x-field>
        <x-field name="password" label="Password"><input id="password" type="password" name="password" required autocomplete="current-password"></x-field>
        <label class="check"><input type="checkbox" name="remember" value="1"> Keep me signed in on this device</label>
        <button class="btn btn-primary" type="submit">Sign in</button>
      </form>
      <p class="auth-foot">Access is limited to authorized staff. Activity is logged.</p>
    </div>
  </main>
</div>
</body>
</html>
