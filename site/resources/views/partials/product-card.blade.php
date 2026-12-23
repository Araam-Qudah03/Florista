{{-- Home page product card (prototype home-collections.js): the menu card's photo, name and price plus one clear action --}}
<article class="row pc" data-id="{{ $product->id }}" role="listitem">
  <button class="row-open" type="button" data-open="{{ $product->id }}" aria-label="{{ $product->tr('name') }}"></button>
  <div class="row-img"><img src="{{ $product->imageUrl() }}" alt="" loading="lazy" decoding="async" width="220" height="340"></div>
  <div class="row-body"><h3>{{ $product->tr('name') }}</h3><span class="row-price">@include('partials.price', ['product' => $product])</span>
    <button class="pc-cta" type="button" data-open="{{ $product->id }}">{{ __('shop.pc_add') }}</button></div>
</article>
