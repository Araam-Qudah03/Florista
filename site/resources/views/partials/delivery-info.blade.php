{{-- Delivery prices, exactly as the owner set them in the web admin («التوصيل») --}}
<details class="dl-info" @if ($open ?? false) open @endif>
  <summary>{{ __('checkout.list_h') }}</summary>
  <dl>
    @foreach (app(\App\Shop\DeliveryPricing::class)->priceList() as $row)
      <div><dt>{{ $row['label'] }}</dt><dd>{{ \App\Shop\Money::format($row['fee']) }}</dd></div>
    @endforeach
  </dl>
  <small>{{ __('checkout.list_note') }}</small>
</details>
