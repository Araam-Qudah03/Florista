{{-- Price as on the platform: the sale price, with the regular price struck through when there is one --}}
@php($money = fn ($n) => \App\Shop\Money::format((float) $n))
@if ($product->sale_price !== null)<s class="was" aria-label="{{ __('shop.was') }}">{{ $money($product->price) }}</s> @endif<b>{{ $money($product->unitPrice()) }}</b>
