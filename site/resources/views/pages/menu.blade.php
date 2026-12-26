@extends('layouts.shop', ['title' => __('shop.mp_title'), 'page' => 'menu'])

@push('head')
  @vite('resources/js/menu.js')
@endpush

@section('content')
<main class="mp" id="menuTop">
  {{-- Menu hero: text and search on the start side, a large faded bouquet photo on the end side --}}
  <div class="wrap mp-head mp-hero">
    <div class="mp-hero-img" aria-hidden="true"><img src="{{ asset('images/site/menu-hero.webp') }}" alt="" width="869" height="880" fetchpriority="high" decoding="async"></div>
    <div class="mp-hero-txt">
      <p class="mp-eyebrow"><span>{{ __('shop.nav_menu') }}</span></p>
      <h1 class="d-l">{{ __('shop.mp_title') }}</h1>
      <p class="mp-sub">{{ __('shop.mp_sub') }}</p>
      <form class="search" id="searchForm" role="search" action="{{ route('menu') }}">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
        <input id="search" name="q" type="search" value="{{ request('q') }}" placeholder="{{ __('shop.search_ph') }}" autocomplete="off">
        <button class="btn primary xs" type="submit">{{ __('shop.search_btn') }}</button>
      </form>
      <fieldset class="pf" id="priceFilter">
        <legend class="pf-t">{{ __('shop.pf_title') }}</legend>
        <label><span>{{ __('shop.pf_min') }}</span><input id="pfMin" type="number" inputmode="decimal" min="0" step="0.5" placeholder="0"></label>
        <label><span>{{ __('shop.pf_max') }}</span><input id="pfMax" type="number" inputmode="decimal" min="0" step="0.5" placeholder="∞"></label>
        <button class="pf-clear" type="button" id="pfClear">{{ __('shop.pf_clear') }}</button>
      </fieldset>
    </div>
  </div>

  {{-- Levels (Step 4h): the first screen shows the main categories; #cat-<id> shows that category's products --}}
  <div class="wrap lv" id="catGrid" hidden>
    <h2 class="lv-h">{{ __('shop.cats_h') }}</h2>
    <div class="lv-grid">
      @foreach ($sections as $category)
        <a class="occ" href="#cat-{{ $category->id }}"><img src="{{ asset($category->image) }}" alt="" loading="lazy" decoding="async" width="330" height="440"><span>{{ $category->tr('name') }}</span></a>
      @endforeach
    </div>
  </div>

  {{-- Sticky category tab bar: "All" first, then one text pill per category --}}
  <div class="cat-bar" id="catBar">
    <button class="cat-arrow prev" id="catPrev" type="button" aria-label="{{ __('shop.prev') }}">‹</button>
    <nav class="cat-tabs" id="catTabs" aria-label="{{ __('shop.nv_cats') }}">
      <button class="cat-tab on" type="button" data-tab="all" aria-current="true"><span>{{ __('shop.all') }}</span></button>
      @foreach ($sections as $category)
        <button class="cat-tab" type="button" data-tab="{{ $category->id }}"><span>{{ $category->tr('name') }}</span></button>
      @endforeach
    </nav>
    <button class="cat-arrow next" id="catNext" type="button" aria-label="{{ __('shop.next') }}">›</button>
  </div>

  <div id="allAnchor" class="all-anchor" aria-hidden="true"></div>
  <nav class="wrap mp-crumb" id="crumb" aria-label="breadcrumb" hidden></nav>
  <div class="wrap mp-list" id="sections">
    @foreach ($sections as $category)
      @php
        $on = $category->sectionProducts->filter->isOrderable()->values();
        $off = $category->sectionProducts->reject->isOrderable()->values();
      @endphp
      <section class="msec" id="cat-{{ $category->id }}" data-sec="{{ $category->id }}" data-name="{{ $category->tr('name') }}">
        <button class="msec-h" type="button" data-collapse="{{ $category->id }}" aria-expanded="true" aria-controls="secList-{{ $category->id }}">
          <span class="msec-t"><img class="msec-mark" src="{{ asset('images/site/emblem-pink.png') }}" alt="" width="30" height="28"><span class="msec-title">{{ $category->tr('name') }}</span><span class="msec-count">{{ \App\Shop\MenuText::count($on->count()) }}</span></span>
          <span class="chev" aria-hidden="true"></span></button>
        <div class="msec-body" id="secList-{{ $category->id }}"><div class="msec-in">
          @foreach ($on as $i => $product)
            @include('partials.menu-row', ['product' => $product, 'position' => $i])
          @endforeach
          @if ($off->isNotEmpty())
            <div class="na-group">
              <button class="na-h" type="button" data-na="{{ $category->id }}" aria-expanded="false"><span>{{ \App\Shop\MenuText::unavailable($off->count()) }}</span><span class="chev" aria-hidden="true"></span></button>
              <div class="na-list">
                @foreach ($off as $i => $product)
                  @include('partials.menu-row', ['product' => $product, 'position' => $on->count() + $i])
                @endforeach
              </div>
            </div>
          @endif
        </div></div>
      </section>
    @endforeach
  </div>
  <p class="empty" id="empty" hidden>{{ __('shop.no_found') }}</p>
</main>
@endsection
