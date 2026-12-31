{{-- Live orders screen (platform "إدارة العمليات"). data-ring tells ops.js how many things wait for the team. --}}
@php
    use App\Enums\OrderChannel;
    use App\Enums\OrderStatus;
    use App\Enums\PaymentMethod;
    use App\Shop\Money;
    $age = function ($time): string {
        $m = (int) $time->diffInMinutes(now(), true);
        return $m < 1 ? __('ops.age_now') : __('ops.age_min', ['m' => $m]);
    };
@endphp
<main class="ops-board" wire:poll.{{ config('shop.orders.board_poll_seconds') }}s data-ring="{{ $ring }}" data-latest="{{ $latestKey }}">
  <div class="ops-bar">
    <div class="ops-status ops-status-{{ $shop['status'] }}" role="group" aria-label="{{ __('ops.shop_status') }}">
      <div class="ops-status-now">
        <b>{{ __('ops.shop_status') }}: {{ __('ops.status_'.$shop['status']) }}</b>
        @if ($shop['status'] === 'busy')
          <span>+{{ $shop['extra_minutes'] }} {{ __('ops.min') }} · {{ $shop['ends_at'] ? __('ops.time_left', ['m' => (int) ceil($shop['ends_in_seconds'] / 60)]) : __('ops.until_off') }}</span>
        @endif
      </div>
      @if ($canMove)
      <div class="ops-status-btns">
        <button type="button" wire:click="setOpen" @class(['on' => $shop['status'] === 'open'])>{{ __('ops.status_open') }}</button>
        <button type="button" wire:click="setBusy" @class(['on' => $shop['status'] === 'busy'])>{{ __('ops.status_busy') }}</button>
        <button type="button" wire:click="setPaused" @class(['on' => $shop['status'] === 'paused'])>{{ __('ops.status_paused') }}</button>
      </div>
      <div class="ops-status-delay">
        <label>{{ __('ops.busy_extra') }}
          <select wire:model="busyExtra">
            @foreach (\App\Shop\ShopStatus::EXTRA_MINUTES as $minutes)
              <option value="{{ $minutes }}">+{{ $minutes }} {{ __('ops.min') }}</option>
            @endforeach
          </select>
        </label>
        <label>{{ __('ops.busy_for') }}
          <select wire:model="busyDuration">
            @foreach (\App\Shop\ShopStatus::DURATION_MINUTES as $minutes)
              <option value="{{ $minutes }}">{{ $minutes >= 60 ? ($minutes / 60).' '.__('ops.hour') : $minutes.' '.__('ops.min') }}</option>
            @endforeach
            <option value="">{{ __('ops.until_off') }}</option>
          </select>
        </label>
        <button type="button" class="ops-status-set" wire:click="setBusy">{{ __('ops.busy_set') }}</button>
      </div>
      @endif
      @if ($shop['changed_by'])
        <small class="ops-status-by">{{ __('ops.last_change', ['who' => $shop['changed_by'], 'when' => \Illuminate\Support\Carbon::parse($shop['changed_at'])->timezone(config('app.timezone'))->format('H:i')]) }}</small>
      @endif
    </div>
    <div class="ops-stats">
      <span>{{ __('ops.new') }} <b>{{ $pending->count() }}</b></span>
      <span>{{ __('ops.working') }} <b>{{ $working->count() }}</b></span>
      <span>{{ __('ops.done_today') }} <b>{{ $completedToday }}</b></span>
      @if ($salesToday !== null)<span>{{ __('ops.sales_today') }} <b>{{ Money::format($salesToday) }}</b></span>@endif
    </div>
  </div>
  <p class="ops-sound-hint" id="soundHint">{{ __('ops.sound_hint') }}</p>
  @if ($flash)<p class="ops-flash" role="alert">{{ $flash }}</p>@endif

  @if ($calls->isNotEmpty())
    <section class="ops-calls" aria-label="{{ __('ops.calls') }}">
      <h2>🛎 {{ __('ops.calls') }}</h2>
      @foreach ($calls as $call)
        <div class="ops-call" wire:key="call-{{ $call->id }}">
          <b>{{ $call->salesUnit->label() }}</b>
          <small>{{ $age($call->created_at) }}</small>
          @if ($call->note)<span class="note">{{ $call->note }}</span>@endif
          @if ($canMove)<button type="button" class="btn primary xs" wire:click="handleCall({{ $call->id }})">{{ __('ops.call_done') }}</button>@endif
        </div>
      @endforeach
    </section>
  @endif

  <div class="ops-cols">
    @foreach (['new' => $pending, 'working' => $working] as $col => $orders)
      <section class="ops-col">
        <h2>{{ __('ops.'.$col) }} <span class="pill-n">{{ $orders->count() }}</span></h2>
        @forelse ($orders as $o)
          @php($next = $o->status->next($o->channel))
          <article @class(['ops-order', 'is-new' => $o->status === OrderStatus::Pending]) wire:key="order-{{ $o->id }}">
            <header>
              <b class="num">#{{ $o->number }}</b>
              <span @class(['st-pill', 'st-'.$o->status->value])>{{ $o->status->label() }}</span>
              <small class="age">{{ $age($o->created_at) }}</small>
            </header>
            <p class="who"><b>{{ $o->customer_name }}</b> · <bdi dir="ltr">{{ $o->customer_phone }}</bdi></p>
            <p class="where">
              <span class="ch ch-{{ $o->channel->value }}">{{ $o->channel->label() }}</span>
              @if ($o->channel !== OrderChannel::Pickup) {{ $o->placeLabel() }} @endif
            </p>
            @if ($arrival = $o->arrivalLabel())
              <p @class(['due', 'late' => $o->isLate()])>@if ($o->express)<span class="express">⚡ {{ __('admin.fast') }}</span>@else<span>{{ $o->deliveryTypeLabel() }}</span> —@endif {{ __('ops.arrival') }}: <b>{{ $arrival }}</b></p>
            @elseif ($o->awaitsArrivalDay())
              <p class="due">{{ $o->deliveryTypeLabel() }}</p>
            @endif
            <p class="pay">{{ $o->payment_method->label() }}@if ($o->payment_method === PaymentMethod::Cliq) · <span class="warn">{{ $o->payment_status->label() }}</span>@endif</p>
            <ul class="items">
              @foreach ($o->lines as $line)
                <li><b>{{ $line->qty }}×</b> {{ $line->name_ar }}@if ($line->optionsText('ar'))<small>{{ $line->optionsText('ar') }}</small>@endif @if ($line->note)<small class="note">📝 {{ $line->note }}</small>@endif</li>
              @endforeach
            </ul>
            @if ($o->notes)<p class="note">📝 {{ $o->notes }}</p>@endif
            <p class="tot">{{ Money::format((float) $o->total) }}</p>
            <footer>
              @if ($canMove && $o->status === OrderStatus::Pending)
                <button type="button" class="btn primary sm" wire:click="accept({{ $o->id }})">{{ __('ops.accept') }}</button>
              @elseif ($canMove && $next)
                <button type="button" class="btn primary sm" wire:click="advance({{ $o->id }})">{{ __('ops.next.'.$next->value) }}</button>
              @endif
              @if ($canCancel)<button type="button" class="btn outline sm" wire:click="openCancel({{ $o->id }})">{{ __('ops.cancel') }}</button>@endif
              <button type="button" class="btn ghost sm" wire:click="showDetails({{ $o->id }})">{{ __('ops.details') }}</button>
            </footer>
          </article>
        @empty
          <p class="ops-empty">{{ __('ops.empty_'.$col) }}</p>
        @endforelse
      </section>
    @endforeach
  </div>

  @if ($cancelId)
    @php($c = $pending->concat($working)->firstWhere('id', $cancelId))
    <div class="ops-modal" role="dialog" aria-modal="true" aria-labelledby="cancelTitle">
      <form class="ops-card" wire:submit="confirmCancel">
        <h2 id="cancelTitle">{{ __('ops.cancel_title', ['n' => $c?->number]) }}</h2>
        <label class="field @error('cancelReason') err @enderror"><span>{{ __('ops.cancel_reason') }} *</span>
          <textarea wire:model.live.debounce.400ms="cancelReason" maxlength="300" placeholder="{{ __('ops.cancel_ph') }}"></textarea>
          @error('cancelReason')<small class="field-err">{{ $message }}</small>@enderror
        </label>
        <div class="btn-row">
          <button type="submit" class="btn danger">{{ __('ops.cancel_go') }}</button>
          <button type="button" class="btn outline" wire:click="closeCancel">{{ __('ops.back') }}</button>
        </div>
      </form>
    </div>
  @endif

  @if ($this->details)
    @php($d = $this->details)
    <div class="ops-modal" role="dialog" aria-modal="true" aria-labelledby="detailsTitle">
      <div class="ops-card ops-details" id="printArea">
        <div class="det-head">
          <h2 id="detailsTitle">{{ __('orders.order') }} #{{ $d->number }}</h2>
          <span @class(['st-pill', 'st-'.$d->status->value])>{{ $d->status->label() }}</span>
        </div>
        <p class="hint"><bdi>{{ $d->created_at->format('Y-m-d H:i') }}</bdi> · <bdi dir="ltr">{{ strtoupper($d->reference) }}</bdi></p>
        <dl class="det-facts">
          <div><dt>{{ __('ops.customer') }}</dt><dd>{{ $d->customer_name }}</dd></div>
          <div><dt>{{ __('ops.phone') }}</dt><dd><a href="tel:{{ $d->customer_phone }}" dir="ltr">{{ $d->customer_phone }}</a></dd></div>
          <div><dt>{{ __('ops.channel') }}</dt><dd>{{ $d->channel->label() }}</dd></div>
          @if ($d->sales_unit_id || $d->sales_unit_name)
            <div><dt>{{ __('ops.table') }}</dt><dd dir="ltr">{{ $d->table_code }}</dd></div>
            <div><dt>{{ __('ops.unit') }}</dt><dd>{{ $d->sales_unit_name }}</dd></div>
          @endif
          @if ($d->channel === OrderChannel::Street)
            <div><dt>{{ __('ops.car') }}</dt><dd>{{ $d->car_type }} / {{ $d->car_color }}</dd></div>
          @endif
          @if ($d->channel === OrderChannel::Delivery)
            <div><dt>{{ __('ops.address') }}</dt><dd>{{ collect([$d->address['building'] ?? '', $d->address['street'] ?? '', __('checkout.apartment').' '.($d->address['apartment'] ?? ''), __('checkout.floor').' '.($d->address['floor'] ?? '')])->filter()->implode('، ') }}@if (! empty($d->address['directions']))<br><small>{{ $d->address['directions'] }}</small>@endif</dd></div>
            <div><dt>{{ __('ops.distance') }}</dt><dd>{{ (float) $d->distance_km }} {{ __('ops.km') }} · @if ($d->express)⚡ @endif{{ $d->deliveryTypeLabel() }}</dd></div>
            @if ($d->arrivalLabel())<div><dt>{{ __('ops.arrival') }}</dt><dd>{{ $d->arrivalLabel() }}</dd></div>@endif
          @endif
          <div><dt>{{ __('ops.payment') }}</dt><dd>{{ $d->payment_method->label() }}@if ($d->payment_status !== \App\Enums\PaymentStatus::Unpaid) · <span class="warn">{{ $d->payment_status->label() }}</span>@endif</dd></div>
          @if ($d->receipt_path)
            <div><dt>{{ __('ops.receipt') }}</dt><dd><a href="{{ route('ops.receipt', $d) }}" target="_blank" rel="noopener">{{ __('ops.receipt_open') }}</a></dd></div>
          @endif
        </dl>
        <ul class="items">
          @foreach ($d->lines as $line)
            <li><b>{{ $line->qty }}×</b> {{ $line->name_ar }} <span class="p">{{ Money::format((float) $line->total) }}</span>@if ($line->optionsText('ar'))<small>{{ $line->optionsText('ar') }}</small>@endif @if ($line->note)<small class="note">📝 {{ $line->note }}</small>@endif</li>
          @endforeach
        </ul>
        @if ($d->notes)<p class="note">{{ __('ops.notes') }}: {{ $d->notes }}</p>@endif
        <div class="sum"><span>{{ __('orders.subtotal') }}</span><b>{{ Money::format((float) $d->subtotal) }}</b></div>
        @if ($label = $d->pointsLabel())<div class="sum"><span>{{ $label }}</span><b>{{ (float) $d->discount > 0 ? '−'.Money::format((float) $d->discount) : '🎁' }}</b></div>
    @elseif ((float) $d->discount > 0)<div class="sum"><span>{{ __('orders.discount') }}</span><b>−{{ Money::format((float) $d->discount) }}</b></div>@endif
        @if ($d->channel === OrderChannel::Delivery)<div class="sum"><span>{{ __('orders.fee') }}</span><b>{{ Money::format((float) $d->delivery_fee) }}</b></div>@endif
        <div class="sum total"><span>{{ __('orders.total') }}</span><span>{{ Money::format((float) $d->total) }}</span></div>
        @if ($d->points_left !== null && $d->status !== \App\Enums\OrderStatus::Cancelled)<p class="note">{{ __('loyalty.balance_after', ['n' => $d->points_left]) }}</p>@endif
        <h3>{{ __('ops.history') }}</h3>
        <ol class="det-history">
          @foreach ($d->statusChanges as $change)
            <li><bdi>{{ $change->created_at->format('H:i') }}</bdi> — {{ $change->to_status->label() }} · {{ $change->user?->name ?? __('ops.by_customer') }}@if ($change->reason) — {{ $change->reason }}@endif</li>
          @endforeach
        </ol>
        <div class="btn-row no-print">
          <button type="button" class="btn primary" onclick="window.print()">{{ __('ops.print') }}</button>
          <button type="button" class="btn outline" wire:click="closeDetails">{{ __('ops.close') }}</button>
        </div>
      </div>
    </div>
  @endif
</main>
