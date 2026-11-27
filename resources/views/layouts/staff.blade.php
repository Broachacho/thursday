{{-- Shared frame for every SB member (staff) page: horizontal header and page content. --}}
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>@yield('title') – Staff – Municipality of Victoria</title>
<script src="{{ asset('js/theme.js') }}"></script>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('css/staff.css') }}">
<link rel="stylesheet" href="{{ asset('css/base.css') }}">
<link rel="stylesheet" href="{{ asset('css/legal.css') }}">
<script src="{{ asset('js/ui.js') }}" defer></script>
@stack('head')
</head>
<body>
<a class="skip-link" href="#main-content">Skip to main content</a>
@php
    $nav = [
        ['staff.dashboard', 'Dashboard', 'staff.dashboard'],
        ['staff.concerns.index', 'Concerns', 'staff.concerns.*'],
        ['staff.recurring', 'Recurring issues', 'staff.recurring*'],
        ['staff.ordinances.index', 'Ordinances', 'staff.ordinances.*'],
        ['staff.categories.index', 'Categories', 'staff.categories.*'],
        ['staff.reports', 'Reports', 'staff.reports*'],
    ];
    $u = auth()->user();
@endphp
<div class="app">
  <header class="topbar role-topbar staff-topbar">
    <div class="role-topbar-inner">
      <div class="side-brand role-brand">
        @include('partials.seal')
        <span class="brand-copy">
          <span class="brand-title">Municipality of Victoria</span>
          <span class="brand-sub">ORIENTAL MINDORO, PHILIPPINES</span>
        </span>
      </div>
      <nav class="side-nav role-nav" id="sidebar" aria-label="Staff navigation">
        @foreach($nav as [$route, $label, $pattern])
          <a href="{{ route($route) }}" class="{{ request()->routeIs($pattern) ? 'active' : '' }}">{{ $label }}</a>
        @endforeach
      </nav>
      <div class="role-right-zone">
        <button class="menu-btn role-menu-toggle" id="menuBtn" type="button" aria-label="Open menu" aria-expanded="false" aria-controls="sidebar">☰</button>
        <div class="topbar-actions">
          @include('partials.notification-menu')
          @include('partials.account-menu', ['accountUser' => $u])
        </div>
      </div>
    </div>
  </header>

  <main class="page role-main" id="main-content">
    @if(session('status'))<div class="callout green flash" role="status">{{ session('status') }}</div>@endif
    @if($errors->any() && !request()->routeIs('staff.ordinances.index'))
      <div class="callout amber flash" role="alert"><b>Please check the following</b>
        <ul>@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif

    @yield('content')
  </main>
  @include('partials.site-footer', ['homeUrl' => route($u->homeRoute())])
</div>

@stack('modals')
<script src="{{ asset('js/staff.js') }}"></script>
@stack('scripts')
</body>
</html>