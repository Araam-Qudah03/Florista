<div class="pc-rail-wrap">
  <button class="pc-arrow prev" type="button" aria-label="{{ __('shop.prev') }}" hidden></button>
  <div class="pc-rail" role="list" aria-label="{{ $label }}">
    @foreach ($products as $product)
      @include('partials.product-card', ['product' => $product])
    @endforeach
  </div>
  <button class="pc-arrow next" type="button" aria-label="{{ __('shop.next') }}" hidden></button>
</div>
