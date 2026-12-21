@php
    $siteName = $site['name'] ?? 'Portal Karyawan';
    $headerName = trim(preg_replace('/\s+Gandasari$/iu', '', $siteName)) ?: $siteName;
    $v = fn (string $f) => asset($f).'?v='.@filemtime(public_path($f));
    $logo = $site['logo_url'] ?? $v('images/gandasari-logo.png');
@endphp
<!doctype html>
{{-- data-hint = default penjelasan bagian: "closed" (tertutup) atau "open" (terbuka). Satu-satunya tempat untuk membalik default. --}}
<html lang="id" data-hint="closed">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>@yield('title', 'Beranda') &middot; {{ $siteName }}</title>
@stack('meta')
<link rel="preload" href="{{ asset('fonts/instrument-sans/instrument-sans-latin-variable.woff2') }}" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="{{ $v('css/site.css') }}">
<script src="{{ $v('js/site.js') }}"></script>
</head>
<body>
@include('partials.icons')
<a class="skip" href="#main">Lewati ke konten</a>

<header class="hd">
  <div class="hd-in">
    <a class="logo" href="{{ route('home') }}" aria-label="Beranda, {{ $siteName }}"><img src="{{ $logo }}" alt="" @if (empty($site['logo_url'])) width="275" height="33" @endif><span>{{ $headerName }}</span></a>
    <button class="burger" type="button" aria-expanded="false" aria-controls="nav" aria-label="Buka menu"><svg aria-hidden="true"><use href="#i-menu"/></svg></button>
    <nav class="nav" id="nav" aria-label="Menu utama">
      <a href="{{ route('home') }}" @if (request()->routeIs('home')) aria-current="page" @endif>Home</a>
      <a href="{{ route('announcements.index') }}" @if (request()->routeIs('announcements.*')) aria-current="page" @endif>Pengumuman</a>
      <a href="{{ route('policies.index') }}" @if (request()->routeIs('policies.*')) aria-current="page" @endif>HR Policy</a>
      <a href="{{ route('directory.index') }}" @if (request()->routeIs('directory.*')) aria-current="page" @endif>Direktori</a>
    </nav>
  </div>
</header>

<main class="pg" id="main">
@yield('content')
</main>

@if (! empty($site['hr_contact_email']) || ! empty($site['hr_contact_phone']))
<footer class="ft">
  <div class="ft-in">
    <p>Hubungi HR:
      @if (! empty($site['hr_contact_email']))<a href="mailto:{{ $site['hr_contact_email'] }}">{{ $site['hr_contact_email'] }}</a>@endif
      @if (! empty($site['hr_contact_email']) && ! empty($site['hr_contact_phone'])) &middot; @endif
      @if (! empty($site['hr_contact_phone']))<a href="tel:{{ preg_replace('/[^0-9+]/', '', $site['hr_contact_phone']) }}">{{ $site['hr_contact_phone'] }}</a>@endif
    </p>
  </div>
</footer>
@endif
</body>
</html>
