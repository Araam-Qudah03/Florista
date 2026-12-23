@if (! $product->isOrderable())
<span class="na-tag">{{ __('shop.unavailable') }}</span>
@elseif (! $n)
<button class="add-btn" type="button" data-add="{{ $product->id }}" aria-label="{{ __('shop.add_aria') }} {{ $product->tr('name') }}">+</button>
@else
<span class="mini-step"><button type="button" data-dec="{{ $product->id }}" aria-label="{{ __('shop.qty_dec') }}">−</button><b>{{ $n }}</b><button type="button" data-add="{{ $product->id }}" aria-label="{{ __('shop.qty_inc') }}">+</button></span>
@endif
