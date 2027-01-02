@extends('layouts.shop', ['title' => __('orders.mine'), 'page' => 'orders'])

@section('content')
<main class="co wrap track">
  <h1 class="co-h">{{ __('orders.mine') }}</h1>
  @if ($points !== null)
    <section class="trk-eta"><p>{{ __('loyalty.title') }}</p><b>{{ __('loyalty.points_n', ['n' => $points]) }}</b>
      @foreach (\App\Shop\Loyalty::status($points) as $line)<small>{{ $line }}</small>@endforeach</section>
  @endif
  @if ($customer)
    <form class="ord-who" method="post" action="{{ route('orders.sign-out') }}" data-sure="{{ __('orders.sign_out_sure') }}" onsubmit="return confirm(this.dataset.sure)">
      @csrf
      <span>{{ __('orders.signed_in_as', ['name' => $customer->name]) }} <bdi>{{ $customer->phone }}</bdi></span>
      <button class="btn outline" type="submit">{{ __('orders.sign_out') }}</button>
    </form>
  @endif
  @if (! $customer)
    <div class="co-empty"><p>{{ __('orders.signin_first') }}</p><a class="btn primary" href="{{ route('checkout') }}">{{ __('checkout.title') }}</a></div>
  @elseif ($orders->isEmpty())
    <div class="co-empty"><p>{{ __('orders.none') }}</p><a class="btn primary" href="{{ route('menu') }}">{{ __('checkout.browse') }}</a></div>
  @else
    <p class="hint">{{ __('orders.mine_l') }}</p>
    <ul class="ord-list">
      @foreach ($orders as $o)
        <li>
          <a href="{{ route('orders.show', $o) }}">
            <span><b>#{{ $o->number }}</b> · {{ $o->channel->label() }}<small><bdi>{{ $o->created_at->format('Y-m-d H:i') }}</bdi> · {{ __('orders.items') }}: {{ (int) $o->lines_sum_qty }}</small>@if ($o->status === \App\Enums\OrderStatus::Completed && ! $o->review_exists)<small class="ord-rate-l">★ {{ __('orders.rate_h') }}</small>@endif</span>
            <span @class(['st-pill', 'st-'.$o->status->value])>{{ $o->status->label() }}</span>
            <b class="p">{{ \App\Shop\Money::format((float) $o->total) }}</b>
          </a>
        </li>
      @endforeach
    </ul>
    {{-- The list follows the shop by itself, as the tracking page does --}}
    <script>
      setInterval(async () => {
        if (document.hidden) return;
        const page = await fetch(location.href, { cache: "no-store" }).then(r => r.ok ? r.text() : "").catch(() => "");
        const fresh = page && new DOMParser().parseFromString(page, "text/html").querySelector(".ord-list");
        const list = document.querySelector(".ord-list");
        // Signed out in another tab: the orders leave this one too
        if (page && !fresh) return location.reload();
        if (fresh && fresh.innerHTML !== list.innerHTML) list.replaceWith(fresh);
      }, 5000);
    </script>
  @endif
</main>
@endsection
