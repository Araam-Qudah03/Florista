@extends('layouts.shop', ['page' => 'home'])

@php
    $locale = app()->getLocale();
    $tx = fn (?array $text): string => $text ? ($text[$locale] ?? $text['ar'] ?? '') : '';
    $unit = \App\Shop\TableSession::current();
    $waIcon = '<svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2Zm0 18.2a8.2 8.2 0 0 1-4.2-1.1l-.3-.2-3 .8.8-2.9-.2-.3A8.2 8.2 0 1 1 12 20.2Zm4.5-6.1c-.2-.1-1.5-.7-1.7-.8s-.4-.1-.6.1-.7.8-.8 1-.3.2-.5.1a6.7 6.7 0 0 1-3.3-2.9c-.3-.4.3-.4.7-1.3.1-.2 0-.3 0-.4l-.8-1.8c-.2-.5-.4-.4-.6-.4h-.5a1 1 0 0 0-.7.3 3 3 0 0 0-.9 2.2 5.2 5.2 0 0 0 1.1 2.7 11.8 11.8 0 0 0 4.5 4c1.7.7 2.3.8 3.2.6a2.7 2.7 0 0 0 1.8-1.2 2.2 2.2 0 0 0 .1-1.2c0-.1-.2-.2-.4-.3Z"/></svg>';
    $channelIcon = [
        'delivery' => '<svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M3 15V9l2-4h9l3 4h2a2 2 0 0 1 2 2v4"/><circle cx="7" cy="16.5" r="2"/><circle cx="17" cy="16.5" r="2"/><path d="M9 16.5h6M3 9h14"/></svg>',
        'pickup' => '<svg width="30" height="30" viewBox="0 0 24 26" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M4 8h16l1 15H3zM8 11V6a4 4 0 0 1 8 0v5"/></svg>',
        'table' => '<svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><path d="M14 14h3v3h-3zM20 14v.01M14 20h.01M17 20h4v-3"/></svg>',
    ];
    $channel = session('checkout.method');
    $bookCats = $sections->whereIn('id', config('shop.booking_categories'));
@endphp

@section('skip')
  <a class="skip" href="#cats">{{ __('shop.skip') }}</a>
@endsection

@push('head')
  @vite('resources/js/home.js')
@endpush

@section('content')
<main id="top">
  {{-- Entrance (Steps 4j–4ad): the welcome text of the first scene in data/scenes.json and bouquet 23's original photo
       (product 2729) in a 16:9 frame; the first downward scroll glides to the next section --}}
  @if ($stage)
    @include('partials.story')
  @else
  <section class="entrance" id="entrance" aria-label="{{ __('shop.en_label') }}">
    <div class="petal-field" aria-hidden="true"></div>
    <div class="en-inner wrap">
      <div class="en-text panel-hero" id="enText">
        @if ($welcome)
          <h1 class="d-xl"><span>{{ $tx($welcome['text']['title'] ?? null) }}</span>@if (! empty($welcome['text']['title_accent'])) <em>{{ $tx($welcome['text']['title_accent']) }}</em>@endif</h1>
          @if (! empty($welcome['text']['body']))<p class="lead">{{ $tx($welcome['text']['body']) }}</p>@endif
        @else
          <h1 class="d-xl"><span>{{ __('shop.brand') }}</span></h1>
        @endif
      </div>
      <div class="en-hero"><img src="{{ asset(config('shop.home.hero_image')) }}" alt="{{ __('shop.hero_alt') }}" width="1600" height="900" decoding="async" fetchpriority="high"></div>
    </div>
    <button class="en-cue" id="enCue" type="button">{{ __('shop.en_cue') }}</button>
  </section>
  @endif

  {{-- «لكل مناسبة وردها»: the look of the Florista UI package; the same occasion categories as below --}}
  @if ($occasions->isNotEmpty())
  <section class="hs lo-sec" id="every-occasion" aria-labelledby="loTitle">
    <div class="wrap lo-grid">
      <div class="lo-copy">
        <p class="mp-eyebrow">{{ __('shop.oc_eyebrow') }}</p>
        <h2 class="d-m" id="loTitle">{{ __('shop.every_occ_h') }}</h2>
        <nav class="lo-list" aria-label="{{ __('shop.every_occ_h') }}">
          @foreach ($occasions as $index => $occasion)
            <a class="{{ $index === 0 ? 'on' : '' }}" href="{{ route('menu') }}#cat-{{ $occasion['category']->id }}">
              <span>{{ __('shop.oc.'.$occasion['key']) }}</span>
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
            </a>
          @endforeach
        </nav>
      </div>
      <div class="lo-art" aria-hidden="true">
        @foreach ($occasions as $index => $occasion)
          <img class="{{ $index === 0 ? 'on' : '' }}" src="{{ $occasion['photo']->imageUrl() }}" alt="" loading="lazy" decoding="async" width="300" height="375">
        @endforeach
      </div>
    </div>
  </section>
  @endif

  {{-- «ما هي المناسبة؟»: occasions the shop's own categories cover (Step 4r) --}}
  @if ($occasions->isNotEmpty())
  <section class="hs pc-sec oc-sec" id="occasions" aria-labelledby="ocTitle">
    <div class="wrap">
      <div class="hs-head"><p class="mp-eyebrow">{{ __('shop.oc_eyebrow') }}</p><h2 class="d-m" id="ocTitle">{{ __('shop.oc_h') }}</h2><p class="muted hs-sub">{{ __('shop.oc_sub') }}</p></div>
      <div class="ocx-grid">
        @foreach ($occasions as $occasion)
          <a class="ocx-card" href="{{ route('menu') }}#cat-{{ $occasion['category']->id }}">
            <span class="ocx-img"><img src="{{ $occasion['photo']->imageUrl() }}" alt="" loading="lazy" decoding="async" width="300" height="375"></span>
            <span class="ocx-label"><b>{{ __('shop.oc.'.$occasion['key']) }}</b><small>{{ __('shop.oc_count', ['n' => $occasion['count']]) }}</small></span>
          </a>
        @endforeach
      </div>
    </div>
  </section>
  @endif

  {{-- «أصناف»: the real categories --}}
  <section class="hs cats-sec" id="cats" aria-labelledby="catsTitle">
    <div class="wrap">
      <div class="hs-head"><p class="mp-eyebrow">{{ __('shop.cats_eyebrow') }}</p><h2 class="d-m" id="catsTitle">{{ __('shop.cats_title') }}</h2><p class="muted hs-sub">{{ __('shop.cats_sub') }}</p></div>
      <div class="lv-grid" id="catsGrid">
        @foreach ($sections as $category)
          <a class="occ" href="{{ route('menu') }}#cat-{{ $category->id }}"><img src="{{ asset($category->image) }}" alt="" loading="lazy" decoding="async" width="330" height="440"><span>{{ $category->tr('name') }}</span></a>
        @endforeach
      </div>
      <p class="cats-all"><a class="btn primary" href="{{ route('menu') }}">{{ __('shop.cats_all') }}</a></p>
    </div>
  </section>

  {{-- «الأكثر مبيعاً»: ranked from real completed orders only; hidden until there are enough (0 orders today) --}}
  @if ($bestSellers->isNotEmpty())
  <section class="hs pc-sec" id="bestsellers" aria-labelledby="bsTitle">
    <div class="wrap">
      <div class="hs-head"><p class="mp-eyebrow">{{ __('shop.bs_eyebrow') }}</p><h2 class="d-m" id="bsTitle">{{ __('shop.bs_h') }}</h2><p class="muted hs-sub">{{ __('shop.bs_sub') }}</p></div>
      @include('partials.rail', ['products' => $bestSellers, 'label' => __('shop.bs_h')])
    </div>
  </section>
  @endif

  {{-- «مختارات فلوريستا»: the owner's picks; until there are any, the first available product of each category --}}
  @if ($featured->isNotEmpty())
  <section class="hs pc-sec" id="featured" aria-labelledby="ftTitle">
    <div class="wrap">
      <div class="hs-head"><p class="mp-eyebrow">{{ __('shop.ft_eyebrow') }}</p><h2 class="d-m" id="ftTitle">{{ __('shop.ft_h') }}</h2><p class="muted hs-sub">{{ __('shop.ft_sub') }}</p></div>
      @include('partials.rail', ['products' => $featured, 'label' => __('shop.ft_h')])
    </div>
  </section>
  @endif

  {{-- «شو بيحكوا زبائننا؟»: approved reviews only, 3 at most; none are invented --}}
  <section class="hs pc-sec rv-sec" id="reviews" aria-labelledby="rvTitle">
    <div class="wrap">
      <div class="hs-head"><p class="mp-eyebrow">{{ __('shop.rv_eyebrow') }}</p><h2 class="d-m" id="rvTitle">{{ __('shop.rv_h') }}</h2>@if ($reviews->isNotEmpty())<p class="muted hs-sub">{{ __('shop.rv_sub') }}</p>@endif</div>
      @if ($reviews->isNotEmpty())
        <div class="rv-lux" data-n="{{ $reviews->count() }}" role="list">
          @foreach ($reviews as $review)
            <figure class="rv-lux-card" role="listitem">
              <span class="rv-lux-q" aria-hidden="true">“</span><blockquote>{{ $review->text }}</blockquote>
              <figcaption><i aria-hidden="true"></i><b>{{ $review->name }}</b>
                <span class="rv-stars" role="img" aria-label="{{ __('shop.rv_stars', ['n' => $review->rating]) }}">{{ str_repeat('★', $review->rating) }}<i>{{ str_repeat('★', 5 - $review->rating) }}</i></span></figcaption>
            </figure>
          @endforeach
        </div>
      @else
        <p class="rv-lux-empty">{{ __('shop.rv_first') }}</p>
      @endif
      <p class="rv-actions"><button class="btn outline sm" type="button" id="rvAdd">{{ __('shop.rv_add') }}</button></p>
    </div>
  </section>

  {{-- «طرق الطلب» (Step 4l): the "channels" scene's title and text, delivery and pickup, then the contact methods --}}
  <section class="hs order-ways" id="order-ways" aria-labelledby="owTitle">
    <div class="wrap ow-wrap">
      <p class="mp-eyebrow">{{ __('shop.nav_order_ways') }}</p>
      <div class="ow-main" id="owMain">
        @if ($ways)
          <h2 class="d-m" id="owTitle">{{ $tx($ways['text']['title'] ?? null) }}</h2>
          @if (! empty($ways['text']['body']))<p class="lead">{{ $tx($ways['text']['body']) }}</p>@endif
        @else
          <h2 class="d-m" id="owTitle">{{ __('shop.nav_order_ways') }}</h2>
        @endif
        <div class="ways">
          @if ($unit && $unit->isTable())
            <a class="way" href="{{ route('menu') }}" aria-pressed="true">{!! $channelIcon['table'] !!}<span><b>{{ __('shop.ch_table') }} — {{ $unit->label() }}</b><small>{{ __('shop.ch_table_on') }}</small></span><span class="arr" aria-hidden="true">→</span></a>
          @endif
          @if (config('shop.delivery.enabled'))
            <a class="way" href="{{ route('order.channel', 'delivery') }}" aria-pressed="{{ $channel === 'delivery' ? 'true' : 'false' }}">{!! $channelIcon['delivery'] !!}<span><b>{{ __('shop.ch_delivery') }}</b><small>{{ __('shop.ch_delivery_l', ['fee' => \App\Shop\Money::format($lowestFee)]) }}</small></span><span class="arr" aria-hidden="true">→</span></a>
          @endif
          @if (config('shop.pickup.enabled'))
            <a class="way" href="{{ route('order.channel', 'pickup') }}" aria-pressed="{{ $channel === 'pickup' ? 'true' : 'false' }}">{!! $channelIcon['pickup'] !!}<span><b>{{ __('shop.ch_pickup') }}</b><small>{{ __('shop.ch_pickup_l') }}</small></span><span class="arr" aria-hidden="true">→</span></a>
          @endif
        </div>
      </div>
      <div class="ow-contact" id="owContact">
        <h3>{{ __('shop.ow_contact') }}</h3>
        <ul class="ow-list">
          <li><a class="ow-wa" href="{{ config('shop.contact.whatsapp') }}" target="_blank" rel="noopener">{!! $waIcon !!}<span>{{ __('shop.ow_wa') }}</span></a></li>
          <li><span class="ow-k">{{ __('shop.ow_call') }}</span>@foreach (config('shop.contact.phones') as $phone)<a href="tel:{{ $phone }}" dir="ltr">{{ $phone }}</a>@if (! $loop->last) · @endif @endforeach</li>
          <li><a href="{{ config('shop.contact.instagram') }}" target="_blank" rel="noopener">Instagram</a> · <a href="{{ config('shop.contact.facebook') }}" target="_blank" rel="noopener">Facebook</a></li>
          <li><span class="ow-k">{{ __('shop.ow_shop') }}</span>{{ config('shop.contact.address.'.$locale) }}</li>
        </ul>
        @if ($bookCats->isNotEmpty())
          <p class="ow-book">{{ __('shop.ow_book') }} @foreach ($bookCats as $category)<a href="{{ route('menu') }}#cat-{{ $category->id }}">{{ $category->tr('name') }}</a>@if (! $loop->last) · @endif @endforeach</p>
        @endif
      </div>
    </div>
  </section>
</main>

{{-- Review form: saved for the shop to approve; nothing shows on the page until it is approved --}}
<dialog class="sheet small rv-sheet" id="reviewSheet" aria-label="{{ __('shop.rv_title') }}">
  <livewire:review-form />
</dialog>
@endsection
