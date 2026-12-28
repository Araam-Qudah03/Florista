{{-- The shop team's screens (Arabic, RTL): live orders, QR cards and sign-in. --}}
<!doctype html>
<html lang="ar" dir="rtl" class="ops-html">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="robots" content="noindex">
<title>{{ $title ?? __('ops.title') }} — {{ config('shop.name.ar') }}</title>
<meta name="theme-color" content="#2B2627">
<link rel="icon" href="{{ asset('favicon.png') }}">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Amiri:wght@400;700&family=Tajawal:wght@400;500;700&display=swap" rel="stylesheet">
@vite(['resources/css/app.css', 'resources/js/ops.js'])
@livewireStyles
</head>
<body class="ops">
@auth
  <header class="ops-top">
    <a class="ops-brand" href="{{ route('ops.board') }}"><img src="{{ asset('images/site/emblem-white.png') }}" alt="" width="36" height="34"><b>{{ __('ops.title') }}</b></a>
    <nav class="ops-nav">
      <a href="{{ route('ops.board') }}" @class(['on' => request()->routeIs('ops.board')])>{{ __('ops.orders') }}</a>
      <a href="{{ route('ops.qr') }}" @class(['on' => request()->routeIs('ops.qr')])>{{ __('ops.qr') }}</a>
    </nav>
    @if (request()->routeIs('ops.board'))
      <button type="button" class="ops-sound" id="soundBtn" data-on="{{ __('ops.sound_on') }}" data-off="{{ __('ops.sound_off') }}">{{ __('ops.sound_off') }}</button>
    @endif
    <span class="ops-user">{{ auth()->user()->name }}</span>
    <form method="post" action="{{ route('ops.logout') }}">@csrf<button class="ops-link" type="submit">{{ __('ops.logout') }}</button></form>
  </header>
@endauth
@yield('content')
@include('partials.made-by')
@livewireScripts
</body>
</html>
