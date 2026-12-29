{{--
  أزهار فلوريستا storefront layout (Baianati). Arabic RTL by default, English second.
  Variables: $title (page title), $page (home | menu | checkout | about | contact | terms | privacy),
  $catalog and $cartState (home and menu, for the item sheet and the cart bar).
--}}
@php
    $page = $page ?? 'page';
    $unit = \App\Shop\TableSession::current();
    $isAr = app()->getLocale() === 'ar';
    $cart = $cartState ?? app(\App\Shop\Cart::class)->state();
    $popup = config('shop.sales_units.order_popup');
    $popupTitle = $popup['title'][app()->getLocale()] ?: $popup['title']['ar'];
    $showQrPopup = $unit && $unit->isTable() && $unit->fromQr && $popupTitle && ! session('qr_popup_seen');
    if ($showQrPopup) { session(['qr_popup_seen' => true]); }
    $shopName = config('shop.name.'.app()->getLocale());
    $shopStatus = \App\Shop\ShopStatus::payload();
    $receiving = $shopStatus['receiving'];
@endphp
<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ $isAr ? 'rtl' : 'ltr' }}" @class(['has-cats', 'has-table' => $unit, 'is-closed' => ! $receiving, 'has-cart' => $cart['count'] > 0 && $page !== 'checkout'])>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>{{ $shopName }} — {{ $title ?? config('shop.tagline.'.app()->getLocale()) }}</title>
<meta name="description" content="{{ $shopName }} — {{ config('shop.tagline.'.app()->getLocale()) }}">
<meta name="theme-color" content="#FBF7F2">
<link rel="icon" href="{{ asset('favicon.png') }}">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Amiri:wght@400;700&family=Aref+Ruqaa:wght@700&family=Bodoni+Moda:ital,wght@0,400;1,400&family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&family=Playfair+Display:ital,wght@0,500;0,600;1,500&family=Tajawal:wght@400;500;700&display=swap" rel="stylesheet">
{{-- The shop config and the page scripts load in <head>: modules are deferred, so they still run after the page is
     parsed, and they are fetched before the long menu body. --}}
@php
    $flConfig = [
        'locale' => app()->getLocale(),
        'strings' => \Illuminate\Support\Arr::except(__('shop'), ['kinds']),
        'cart' => $cart,
        'routes' => [
            'lines' => route('cart.lines.store'),
            'line' => url('/cart/lines'),
            'decrement' => url('/cart/products'),
            'menu' => route('menu'),
            'booking' => url('/booking'),
            'checkout' => route('checkout'),
            'waiter' => route('waiter.store'),
            'waiterStatus' => route('waiter.status'),
        ],
        'bookingCategories' => config('shop.booking_categories'),
        'noteMax' => (int) config('shop.note_max_length'),
        'catalog' => $catalog ?? null,
    ];
@endphp
{{-- Plain JSON (valid JavaScript): Js::from() escapes every quote, slash and Arabic letter, which made the menu page
     about 450 KB. JSON_HEX_TAG keeps a closing script tag inside a text from ending this script. --}}
<script>window.FL_CONFIG = {!! json_encode($flConfig, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_THROW_ON_ERROR) !!};</script>
@vite(['resources/css/app.css', 'resources/js/app.js'])
@stack('head')
@livewireStyles
</head>
<body @class([$page, 'page' => $page !== 'home', 'look' => true]) data-page="{{ $page }}">
<div class="site-garden" aria-hidden="true"></div>
@yield('skip')

@if (app()->environment('local'))
  <div class="proto-flag">{{ __('shop.dev_flag') }}</div>
@endif

@include('partials.header', ['page' => $page])

@unless ($receiving)
  {{-- The team paused the shop on the live orders screen, the app or the admin --}}
  <p class="closed-bar" role="status">{{ __('orders.closed_bar') }}</p>
@endunless

@if ($shopStatus['status'] === \App\Shop\ShopStatus::BUSY)
  {{-- Busy: orders are taken, with the extra preparation time already added to the times shown --}}
  <p class="closed-bar busy-bar" role="status">{{ __('orders.busy_bar', ['m' => $shopStatus['extra_minutes']]) }}</p>
@endif

@if ($unit)
  <div class="table-bar" id="tableBar">
    <span>{{ $unit->isStreet() ? '🚗' : '🌷' }} {{ $unit->label() }}</span>
    @if ($unit->showsWaiterButton())
      <button class="btn outline xs" id="waiterBtn" type="button">{{ __('shop.call_waiter') }}</button>
    @endif
  </div>
@endif

@yield('content')

@include('partials.footer')

<a class="wa-float" href="{{ config('shop.contact.whatsapp') }}" target="_blank" rel="noopener" aria-label="{{ __('words.whatsapp') }}">
  <svg viewBox="0 0 24 24" width="26" height="26" fill="currentColor" aria-hidden="true"><path d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2Zm0 18.2a8.2 8.2 0 0 1-4.2-1.1l-.3-.2-3 .8.8-2.9-.2-.3A8.2 8.2 0 1 1 12 20.2Zm4.5-6.1c-.2-.1-1.5-.7-1.7-.8-.2-.1-.4-.1-.6.1l-.8 1c-.1.2-.3.2-.5.1a6.7 6.7 0 0 1-3.3-2.9c-.2-.4.2-.4.7-1.3.1-.2 0-.3 0-.4l-.8-1.8c-.2-.5-.4-.4-.6-.4h-.5a1 1 0 0 0-.7.3 3 3 0 0 0-.9 2.2 5.2 5.2 0 0 0 1.1 2.8 11.9 11.9 0 0 0 4.6 4c1.7.7 2.4.8 3.2.7.5-.1 1.5-.6 1.7-1.2.2-.6.2-1.1.2-1.2-.1-.1-.3-.2-.5-.3Z"/></svg>
</a>

<div class="toast" id="toast" role="status" aria-live="polite"></div>

@if ($page !== 'checkout')
  {{-- Floating cart bar (platform psMenuFixedCart): View cart · count · total --}}
  <a class="cart-bar{{ $cart['count'] > 0 ? ' on' : '' }}" id="cartBar" href="{{ route('checkout') }}" aria-hidden="{{ $cart['count'] > 0 ? 'false' : 'true' }}" tabindex="{{ $cart['count'] > 0 ? 0 : -1 }}">
    <span class="cb-main"><svg width="20" height="20" viewBox="0 0 24 26" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 8h16l1 15H3zM8 11V6a4 4 0 0 1 8 0v5"/></svg>{{ __('shop.view_cart') }}</span>
    <span class="cb-meta"><span class="cb-count" data-cart-count>{{ $cart['count'] }}</span><b data-cart-total>{{ $cart['subtotal_label'] }}</b></span>
  </a>
@endif

{{-- Call chooser (platform psCallSheet: «اختر رقماً للاتصال» with both numbers) --}}
<dialog class="sheet small" id="callSheet" aria-labelledby="callTitle">
  <div class="sh-in"><div class="sh-top"><h2 class="sh-h" id="callTitle">{{ __('shop.call_pick') }}</h2><button class="ghost" type="button" data-close aria-label="{{ __('shop.close') }}">✕</button></div>
    @foreach (config('shop.contact.phones') as $phone)
      <a class="btn soft block call-row" href="tel:{{ $phone }}"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2"/></svg><span dir="ltr">{{ $phone }}</span></a>
    @endforeach
    <button class="btn outline sm block" type="button" data-close>{{ __('shop.close') }}</button>
  </div>
</dialog>

@if ($unit?->showsWaiterButton())
  {{-- Call the waiter (platform «النداء على موظف»: optional note, 5 minutes between calls) --}}
  <dialog class="sheet small" id="waiterSheet" aria-labelledby="waiterTitle">
    <form class="sh-in" id="waiterForm" novalidate>
      <div class="sh-top"><h2 class="sh-h" id="waiterTitle">{{ __('shop.waiter_title') }}</h2><button class="ghost" type="button" data-close aria-label="{{ __('shop.close') }}">✕</button></div>
      <label class="field"><span>{{ __('shop.waiter_note') }}</span><textarea name="note" maxlength="1000" placeholder="{{ __('shop.waiter_ph') }}"></textarea></label>
      <p class="hint" id="waiterWait" hidden></p>
      <div class="nm-actions"><button type="button" class="btn outline sm" data-close>{{ __('shop.close') }}</button><button type="submit" class="btn primary sm">{{ __('shop.waiter_send') }}</button></div>
    </form>
  </dialog>
@endif

@if ($showQrPopup)
  {{-- QR pop-up: once per scan, only when the shop has set a text (empty today, so it never shows) --}}
  <dialog class="sheet small" id="qrPop" data-open-on-load>
    <div class="sh-in">
      <img src="{{ asset('images/site/emblem-pink.png') }}" alt="" width="56" height="53" style="margin:0 auto 10px">
      <h2 class="sh-h">{{ $popupTitle }}</h2>
      <p class="hint">{{ $popup['text'][app()->getLocale()] ?: $popup['text']['ar'] }}</p>
      <button class="btn primary block" data-close type="button">{{ __('shop.start_order') }}</button>
    </div>
  </dialog>
@endif

@livewireScripts
</body>
</html>
