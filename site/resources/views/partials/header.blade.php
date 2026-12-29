{{--
  Header from the approved prototype (prototype/nav.js, Steps 4p–4r): ☰ and search on phones and tablets, the logo,
  the search box, language, call and cart, then a row of the categories with dropdowns (≥ 1024 px). No «اطلب الآن»
  link: ordering starts from the cart, the item sheet and «طرق الطلب» on the home page (Step 4r).
--}}
@php
    $navSections = app(\App\Shop\Catalog::class)->sections();
    $bookCats = config('shop.booking_categories');
    $isAr = app()->getLocale() === 'ar';
    $cartCount = ($cartState ?? app(\App\Shop\Cart::class)->state())['count'];
    $icon = [
        'search' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>',
        'burger' => '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>',
        'close' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>',
    ];
    $q = request('q', '');
    $signedIn = (bool) \App\Shop\CustomerSession::current();
@endphp
<header class="hdr" id="hdr">
  <button class="ghost nv-burger" type="button" aria-controls="navDrawer" aria-expanded="false" aria-label="{{ __('shop.nv_menu') }}">{!! $icon['burger'] !!}</button>
  <a class="hdr-logo" href="{{ route('home') }}" aria-label="{{ config('shop.name.'.app()->getLocale()) }}">
    <img class="wm wm-ink" src="{{ asset('images/site/wordmark-pink.png') }}" alt="Flò.Rista" width="122" height="31">
    <img class="wm wm-light" src="{{ asset('images/site/wordmark-white.png') }}" alt="" width="122" height="31">
  </a>
  <form class="hdr-search" role="search" action="{{ route('menu') }}">
    <input type="search" name="q" value="{{ $q }}" placeholder="{{ __('shop.nv_search_ph') }}" aria-label="{{ __('shop.nv_search') }}" enterkeyhint="search">
    <button type="submit" aria-label="{{ __('shop.nv_search') }}">{!! $icon['search'] !!}</button>
  </form>
  <div class="hdr-actions">
    <button class="ghost nv-search-btn" type="button" aria-label="{{ __('shop.nv_search') }}">{!! $icon['search'] !!}</button>
    <a class="ghost lang" href="{{ route('locale', $isAr ? 'en' : 'ar') }}" hreflang="{{ $isAr ? 'en' : 'ar' }}" aria-label="{{ __('shop.language') }}">{{ __('shop.language_short') }}</a>
    <button class="ghost call-btn" type="button" aria-label="{{ __('shop.call') }}">
      <svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2"/></svg>
    </button>
    @if ($signedIn)
      {{-- «طلباتي» (platform: the customer's orders), shown once the customer has signed in at checkout --}}
      <a class="ghost orders-btn" href="{{ route('orders.index') }}" aria-label="{{ __('shop.my_orders') }}" @if (($page ?? '') === 'orders') aria-current="page" @endif>
        <svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M6 3h12v18l-3-2-3 2-3-2-3 2zM9 8h6M9 12h6M9 16h4"/></svg>
      </a>
    @endif
    <a class="ghost bag-btn" href="{{ route('checkout') }}" aria-label="{{ __('shop.cart') }}">
      <svg width="23" height="23" viewBox="0 0 24 26" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 8h16l1 15H3zM8 11V6a4 4 0 0 1 8 0v5"/></svg>
      <span class="bag-count" @if (! $cartCount) hidden @endif>{{ $cartCount }}</span>
    </a>
  </div>
  <nav class="hdr-cats" id="hdrCats" aria-label="{{ __('shop.nv_cats') }}">
    <ul class="hc-list">
      <li><a class="hc-link hc-all" href="{{ route('menu') }}">{{ __('shop.nv_all') }}</a></li>
      @foreach ($navSections as $category)
        @php($items = $category->sectionProducts->filter->isOrderable()->values())
        <li class="hc-item" data-cat="{{ $category->id }}">
          <a class="hc-link" href="{{ route('menu') }}#cat-{{ $category->id }}" aria-haspopup="true" aria-expanded="false" aria-controls="hcDrop{{ $category->id }}">{{ $category->tr('name') }}<i class="hc-chev" aria-hidden="true"></i></a>
          <div class="hc-drop" id="hcDrop{{ $category->id }}">
            <div class="hc-drop-in">
              <a class="hc-feat" href="{{ route('menu') }}#cat-{{ $category->id }}"><img src="{{ asset($category->image) }}" alt="" loading="lazy" decoding="async" width="330" height="440"><span><b>{{ $category->tr('name') }}</b><small>{{ \App\Shop\MenuText::count($items->count()) }}@if (in_array($category->id, $bookCats, true)) · {{ __('shop.nv_book') }}@endif</small></span></a>
              <div class="hc-col">
                <p class="hc-h">{{ __('shop.nv_from') }}</p>
                <div class="hc-prods">
                  @foreach ($items->take(6) as $product)
                    @include('partials.nav-product', ['product' => $product])
                  @endforeach
                </div>
                <a class="btn primary sm hc-more" href="{{ route('menu') }}#cat-{{ $category->id }}">{{ __('shop.nv_view_all') }} ({{ $items->count() }})</a>
              </div>
            </div>
          </div>
        </li>
      @endforeach
    </ul>
  </nav>
</header>

{{-- Drawer for phones and tablets: search, the categories with a few products each, call, WhatsApp, language --}}
<dialog class="nv-drawer" id="navDrawer" aria-label="{{ __('shop.nv_menu') }}">
  <div class="nd-head">
    <a class="nd-logo" href="{{ route('home') }}"><img src="{{ asset('images/site/wordmark-pink.png') }}" alt="Flò.Rista" width="110" height="28"></a>
    <button class="ghost nd-close" type="button" aria-label="{{ __('shop.nv_close') }}">{!! $icon['close'] !!}</button>
  </div>
  <form class="nd-search" role="search" action="{{ route('menu') }}"><input type="search" name="q" placeholder="{{ __('shop.nv_search_ph') }}" aria-label="{{ __('shop.nv_search') }}" enterkeyhint="search"><button type="submit" aria-label="{{ __('shop.nv_search') }}">{!! $icon['search'] !!}</button></form>
  <nav class="nd-nav" aria-label="{{ __('shop.nv_cats') }}">
    <a class="nd-top" href="{{ route('home') }}">{{ __('shop.nav_home') }}</a>
    <a class="nd-top" href="{{ route('menu') }}">{{ __('shop.nv_all') }}</a>
    <p class="nd-h">{{ __('shop.nv_cats') }}</p>
    <ul class="nd-list">
      @foreach ($navSections as $category)
        @php($items = $category->sectionProducts->filter->isOrderable()->values())
        <li class="nd-cat" data-cat="{{ $category->id }}">
          <div class="nd-row"><a href="{{ route('menu') }}#cat-{{ $category->id }}"><img src="{{ asset($category->image_tab) }}" alt="" loading="lazy" width="40" height="40"><span>{{ $category->tr('name') }}<small>{{ \App\Shop\MenuText::count($items->count()) }}</small></span></a>
            <button class="nd-tog" type="button" aria-expanded="false" aria-controls="ndSub{{ $category->id }}" aria-label="{{ __('shop.nv_open', ['name' => $category->tr('name')]) }}"><i aria-hidden="true"></i></button></div>
          <div class="nd-sub" id="ndSub{{ $category->id }}"><div class="nd-sub-in">
            @foreach ($items->take(3) as $product)
              @include('partials.nav-product', ['product' => $product])
            @endforeach
            <a class="nd-more" href="{{ route('menu') }}#cat-{{ $category->id }}">{{ __('shop.nv_view_all') }} ({{ $items->count() }}) {{ $isAr ? '‹' : '›' }}</a>
          </div></div>
        </li>
      @endforeach
    </ul>
    <a class="nd-top" href="{{ route('orders.index') }}">{{ __('shop.my_orders') }}</a>
    <a class="nd-top" href="{{ route('about') }}">{{ __('shop.nav_about') }}</a>
    <a class="nd-top" href="{{ route('contact') }}">{{ __('shop.nav_contact') }}</a>
  </nav>
  <div class="nd-foot">
    <button class="nd-top call-btn" type="button">{{ __('shop.call') }}</button>
    <a class="nd-top" href="{{ config('shop.contact.whatsapp') }}" target="_blank" rel="noopener">{{ __('shop.nv_wa') }}</a>
    <a class="nd-top lang" href="{{ route('locale', $isAr ? 'en' : 'ar') }}">{{ __('shop.language') }}</a>
  </div>
</dialog>
