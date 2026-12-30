{{-- The two kinds of delivery and their prices, exactly as the owner set them in the web admin («التوصيل») --}}
@php($pricing = app(\App\Shop\DeliveryPricing::class))
<details class="dl-info" @if ($open ?? false) open @endif>
  <summary>{{ __('checkout.list_h') }}</summary>
  @if (config('shop.delivery.express.enabled'))
    <h3><span aria-hidden="true">⚡</span> {{ __('checkout.fast') }}</h3>
    <p>{{ \App\Shop\DeliveryQuote::fastCondition() }}</p>
    <dl>
      @foreach ($pricing->fastPriceList() as $row)
        <div><dt>{{ $row['label'] }}</dt><dd>{{ \App\Shop\Money::format($row['fee']) }}</dd></div>
      @endforeach
    </dl>
    <h3>{{ __('checkout.normal') }}</h3>
  @endif
  <dl>
    @foreach ($pricing->priceList() as $row)
      <div><dt>{{ $row['label'] }}@if ($row['when'])<small>{{ $row['when'] }}</small>@endif</dt><dd>{{ \App\Shop\Money::format($row['fee']) }}</dd></div>
    @endforeach
  </dl>
  <small>{{ __('checkout.list_note') }}</small>
</details>
