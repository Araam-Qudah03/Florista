{{-- Menu card (prototype rowHTML, 2026-12-22): photo with its place in the section and the + / stepper, then the name
     and the price badge. One template for every product. Same data, actions and item sheet as the platform's row. --}}
@php
    $searchText = mb_strtolower(implode(' ', [$product->name_ar, $product->name_en, $product->description_ar, $product->description_en, $category->name_ar, $category->name_en]));
    $orderable = $product->isOrderable();
@endphp
<article @class(['row', 'na' => ! $orderable]) data-id="{{ $product->id }}" data-search="{{ $searchText }}">
  <button class="row-open" type="button" data-open="{{ $product->id }}" @disabled(! $orderable) aria-label="{{ $product->tr('name') }}"></button>
  <div class="row-img"><img src="{{ $product->imageUrl() }}" alt="" loading="lazy" decoding="async" width="220" height="340">
    <span class="row-no" aria-hidden="true">{{ str_pad((string) ($position + 1), 2, '0', STR_PAD_LEFT) }}</span>
    <span class="row-act" data-act-for="{{ $product->id }}">@include('partials.row-act', ['product' => $product, 'n' => $qty[$product->id] ?? 0])</span></div>
  <div class="row-body">
    <h3>{{ $product->tr('name') }}</h3>
    <span class="row-price">@include('partials.price', ['product' => $product])</span>
    @if ($orderable && in_array($category->id, config('shop.booking_categories'), true))<a class="row-book" href="{{ route('booking', $product) }}">{{ __('shop.book_short') }}</a>@endif
    @if ($product->tr('description'))<p>{{ $product->tr('description') }}</p>@endif
  </div>
</article>
