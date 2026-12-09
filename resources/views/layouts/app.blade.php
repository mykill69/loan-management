<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>@yield('title', 'Dashboard') · {{ config('app.name') }}</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500&family=IBM+Plex+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="{{ asset('css/app.css') }}?v=9">
  @stack('head')
</head>
<body>
<div class="app">
  <aside class="sidebar" id="sidebar">
    <x-brand/>
    @php($nav = [
      ['dashboard', 'Dashboard', 'dashboard', 'dashboard'],
      ['loans.index', 'Loans', 'loans', 'loans.*'],
      ['borrowers.index', 'Borrowers', 'users', 'borrowers.*'],
      ['payments.index', 'Ledger', 'ledger', 'payments.*'],
      ['calendar', 'Due dates', 'calendar', 'calendar'],
      ['reports', 'Reports', 'reports', 'reports'],
    ])
    <div class="nav-label">Workspace</div>
    <ul class="nav">
      @foreach($nav as [$route, $label, $icon, $pattern])
        <li><a href="{{ route($route) }}" class="{{ request()->routeIs($pattern) ? 'active' : '' }}" @if(request()->routeIs($pattern)) aria-current="page" @endif><x-icon :name="$icon"/>{{ $label }}</a></li>
      @endforeach
      @can('admin')
        <li class="nav-sep" role="separator"></li>
        <li><a href="{{ route('users.index') }}" class="{{ request()->routeIs('users.*') ? 'active' : '' }}" @if(request()->routeIs('users.*')) aria-current="page" @endif><x-icon name="settings"/>Accounts &amp; activity</a></li>
      @endcan
    </ul>
    @php($u = auth()->user())
    <div class="user-box">
      <span class="avatar" aria-hidden="true">{{ collect(explode(' ', $u->name))->take(2)->map(fn ($w) => mb_substr($w, 0, 1))->implode('') }}</span>
      <div class="who"><strong>{{ $u->name }}</strong><span>{{ $u->role }}</span></div>
      <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit" class="icon-btn" aria-label="Sign out" title="Sign out"><x-icon name="logout"/></button></form>
    </div>
  </aside>
  <div class="scrim" onclick="document.getElementById('sidebar').classList.remove('open')"></div>
  <div class="main">
    <header class="topbar">
      <button type="button" class="icon-btn menu-btn" aria-label="Open menu" aria-controls="sidebar" onclick="document.getElementById('sidebar').classList.toggle('open')"><x-icon name="menu"/></button>
      <div class="crumb">{{ config('app.name') }} / <b>@yield('title', 'Dashboard')</b></div>
      <time class="today" datetime="{{ now()->toDateString() }}">{{ now()->format('D, M j Y') }}</time>
    </header>
    <main class="content">
      @if(session('success'))<div class="alert alert-success" role="status" id="flash-success">{{ session('success') }}</div>@endif
      @if($errors->any())
        <div class="alert alert-error" role="alert">Please fix the following:
          <ul>@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
      @endif
      @yield('content')
    </main>
  </div>
</div>
<dialog id="pdf-dlg" class="pdf-dlg" aria-labelledby="pdf-dlg-title">
  <div class="pdf-head">
    <strong class="pdf-title" id="pdf-dlg-title">Document</strong>
    <div class="actions">
      <button type="button" class="btn btn-primary btn-sm" data-pdf-print><x-icon name="print"/>Print</button>
      <a class="btn btn-outline btn-sm" data-pdf-download href="#"><x-icon name="download"/>Download</a>
      <a class="btn btn-outline btn-sm" data-pdf-newtab href="#" target="_blank" rel="noopener">New tab</a>
      <button type="button" class="icon-btn" aria-label="Close" onclick="this.closest('dialog').close()"><x-icon name="close"/></button>
    </div>
  </div>
  <div class="pdf-body"><div class="pdf-loading">Preparing document…</div><iframe title="Document preview"></iframe></div>
</dialog>
<script>window.APP_CURRENCY = @json(config('app.currency'));</script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.14.5/dist/sweetalert2.all.min.js"></script>
<script src="{{ asset('js/app.js') }}?v=1"></script>
<script>document.addEventListener('keydown', function (e) { if (e.key === 'Escape') document.getElementById('sidebar').classList.remove('open'); });</script>
@stack('scripts')
</body>
</html>
