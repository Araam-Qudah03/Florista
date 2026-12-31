{{-- One order as its customer follows it (platform "My orders"); the status refreshes by itself. --}}
@php
    use App\Enums\OrderChannel;
    use App\Enums\OrderStatus;
    use App\Shop\Money;
    $o = $order;
    $cancelled = $o->status === OrderStatus::Cancelled;
    $stepIndex = array_search($o->status, $steps, true);
@endphp
<main class="co wrap track" wire:poll.{{ config('shop.orders.track_poll_seconds') }}s>
  @if ($justPlaced)
    <div class="co-done">
      <div class="ok-ic">✅</div>
      <h1 class="d-m">{{ __('orders.placed_title') }}</h1>
      <p class="hint">{{ __('orders.placed_l') }}</p>
      <div class="co-box">
        <p>{{ __('orders.number') }}: <b>#{{ $o->number }}</b></p>
        <p>{{ __('orders.reference') }}: <b dir="ltr">{{ strtoupper($o->reference) }}</b></p>
        @if ($o->prep_minutes > 0)<p>{{ __('orders.prep') }}: <b>{{ $o->prep_minutes }} {{ __('shop.min') }}</b></p>@endif
      </div>
      <div class="btn-row center"><a class="btn outline" href="{{ route('orders.index') }}">{{ __('orders.track_all') }}</a></div>
    </div>
  @endif

  @if ($arrival = $o->arrivalLabel())
    <section @class(['trk-eta', 'late' => $o->isLate()]) role="status">
      <p>{{ __('orders.arrival') }} — {{ $o->deliveryTypeLabel() }}</p>
      <b>{{ $arrival }}</b>
      <small>
        @if ($o->isLate()) {{ __('orders.arrival_late') }}
        @elseif (! $o->express)
        @elseif ($o->delivery_due_to?->isToday()) {{ __('orders.arrival_left', ['m' => \App\Shop\DeliveryEstimate::label(max(1, (int) ceil(now()->diffInMinutes($o->delivery_due_from))), max(1, (int) ceil(now()->diffInMinutes($o->delivery_due_to))))]) }}
        @elseif (! $o->delivery_due_to) {{ __('orders.arrival_wait') }}
        @endif
      </small>
    </section>
  @elseif ($o->awaitsArrivalDay())
    <section class="trk-eta" role="status">
      <p>{{ __('orders.arrival') }} — {{ $o->deliveryTypeLabel() }}</p>
      <small>{{ __('orders.arrival_shop') }}</small>
    </section>
  @endif

  @if ($o->status === OrderStatus::Completed)<livewire:order-review :order="$o" :key="'review-'.$o->id" />@endif

  <section class="trk-card">
    <div class="trk-head">
      <h1 class="co-h">{{ __('orders.order') }} #{{ $o->number }}</h1>
      <span @class(['st-pill', 'st-'.$o->status->value])>{{ $o->status->label() }}</span>
    </div>
    <p class="hint">{{ __('orders.placed_at') }}: <bdi>{{ $o->created_at->timezone(config('app.timezone'))->format('Y-m-d H:i') }}</bdi></p>

    @if ($cancelled)
      <div class="closed-note">{{ __('orders.cancelled_l') }} @if ($o->cancelReason()) {{ __('orders.reason') }}: {{ $o->cancelReason() }} @endif</div>
    @else
      <ol class="trk-steps" aria-label="{{ __('orders.status.'.$o->status->value) }}">
        @foreach ($steps as $i => $step)
          @php($done = $i < $stepIndex || $o->status === \App\Enums\OrderStatus::Completed)
          <li @class(['done' => $done, 'on' => ! $done && $i === $stepIndex])>
            <span class="dot" aria-hidden="true">{{ $done ? '✓' : $i + 1 }}</span>
            <b>{{ $step->label() }}</b>
            @if ($reached->has($step->value))<small><bdi>{{ $reached[$step->value]->timezone(config('app.timezone'))->format('H:i') }}</bdi></small>@endif
          </li>
        @endforeach
      </ol>
      <p class="hint">{{ __('orders.auto') }}</p>
    @endif

    <dl class="trk-facts">
      <div><dt>{{ __('orders.where') }}</dt><dd>{{ $o->channel->label() }}@if ($o->channel !== OrderChannel::Pickup) — {{ $o->placeLabel() }}@endif</dd></div>
      <div><dt>{{ __('orders.payment') }}</dt><dd>{{ $o->payment_method->label() }}@if ($o->payment_status !== \App\Enums\PaymentStatus::Unpaid) · {{ $o->payment_status->label() }}@endif@if ($o->payment_note) <small class="muted">— {{ $o->payment_note }}</small>@endif</dd></div>
      @if ($o->prep_minutes > 0)<div><dt>{{ __('orders.prep') }}</dt><dd>{{ $o->prep_minutes }} {{ __('shop.min') }}</dd></div>@endif
    </dl>

    <h2 class="co-h2">{{ __('orders.items') }}</h2>
    @foreach ($o->lines as $line)
      @php($extra = collect([$line->optionsText(), $line->note])->filter()->implode(' — '))
      <div class="trk-line"><span class="q">{{ $line->qty }}×</span><span class="n"><b>{{ app()->getLocale() === 'en' ? $line->name_en : $line->name_ar }}</b>@if ($extra)<small>{{ $extra }}</small>@endif</span><span class="p">{{ Money::format((float) $line->total) }}</span></div>
    @endforeach
    @if ($o->notes)<p class="hint">{{ __('orders.notes') }}: {{ $o->notes }}</p>@endif

    <div class="sum"><span>{{ __('orders.subtotal') }}</span><b>{{ Money::format((float) $o->subtotal) }}</b></div>
    @if ($label = $o->pointsLabel())<div class="sum"><span>{{ $label }}</span><b>{{ (float) $o->discount > 0 ? '−'.Money::format((float) $o->discount) : '🎁' }}</b></div>
    @elseif ((float) $o->discount > 0)<div class="sum"><span>{{ __('orders.discount') }}</span><b>−{{ Money::format((float) $o->discount) }}</b></div>@endif
    @if ($o->channel === OrderChannel::Delivery)<div class="sum"><span>{{ __('orders.fee') }}</span><b>{{ Money::format((float) $o->delivery_fee) }}</b></div>@endif
    <div class="sum total"><span>{{ __('orders.total') }}</span><span>{{ Money::format((float) $o->total) }}</span></div>
    @if ($o->points_left !== null && $o->status !== \App\Enums\OrderStatus::Cancelled)<p class="hint">{{ __('loyalty.balance_after', ['n' => $o->points_left]) }}</p>@endif
    @if ($o->points_earned)<p class="hint">{{ __('loyalty.earned_n', ['n' => $o->points_earned]) }}</p>@endif
  </section>
</main>
