{{-- Checkout: Baianati Platform's /checkout UX (baianati-reference/platform-ux.md) in the approved prototype's look.
     "Confirm and pay" saves the order and opens its success page. --}}
@php
    use App\Shop\Money;
    $totals = $this->totals;
    $money = fn ($n) => Money::format((float) $n);
@endphp
<main class="co wrap" id="co">
    <ol class="steps">
      <li class="{{ $step === 1 ? 'on' : 'done' }}"><span>1</span>{{ __('checkout.step_cart') }}</li>
      <li class="{{ $step === 2 ? 'on' : '' }}"><span>2</span>{{ __('checkout.step_pay') }}</li>
    </ol>

    @unless ($receiving)
      <p class="closed-note" role="status">{{ __('orders.closed') }}</p>
    @endunless

    @if ($cart->isEmpty())
      <div class="co-empty"><p>{{ __('checkout.cart_empty') }}</p><a class="btn primary" href="{{ route('menu') }}">{{ __('checkout.browse') }}</a></div>
    @else
      <div class="co-grid">
        <section class="co-main">
          @if ($step === 1)
            <h1 class="co-h">{{ __('checkout.step_cart') }} <span class="pill-n">{{ $cart->count() }}</span></h1>
            @foreach ($cart->lines() as $line)
              @php($extra = collect([$line->optionsText(), $line->note])->filter()->implode(' — '))
              <div class="cline" wire:key="line-{{ $line->key }}">
                <img src="{{ $line->product->imageUrl() }}" alt="">
                <div class="cl-body"><b>{{ $line->product->tr('name') }}</b>@if ($extra)<small>{{ $extra }}</small>@endif<span class="cl-price">{{ $money($line->total()) }}</span></div>
                <div class="cl-act">
                  <span class="mini-step"><button type="button" wire:click="decrement('{{ $line->key }}')" aria-label="{{ __('shop.qty_dec') }}">−</button><b>{{ $line->qty }}</b><button type="button" wire:click="increment('{{ $line->key }}')" aria-label="{{ __('shop.qty_inc') }}">+</button></span>
                  <button type="button" class="cl-del" wire:click="removeLine('{{ $line->key }}')" aria-label="{{ __('checkout.remove') }}"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13"/></svg></button>
                </div>
              </div>
            @endforeach
          @else
            @if ($customer)
              <p class="signed">{{ __('checkout.signed_as') }} <b>{{ $customer['name'] }}</b> · <span dir="ltr">{{ $customer['phone'] }}</span></p>
            @endif

            <h2 class="co-h2">{{ __('checkout.method') }}</h2>
            @if ($channel === 'table')
              <div class="rcard sel"><span class="rc-t"><b>{{ $unit->label() }}</b><small>{{ __('checkout.table_l') }}</small></span></div>
            @elseif ($channel === 'street')
              <div class="rcard sel"><span class="rc-t"><b>{{ $unit->label() }}</b><small>{{ __('checkout.street_l') }}</small></span></div>
              <div class="co-box"><h3>{{ __('checkout.car_h') }}</h3><p class="hint">{{ __('checkout.car_need') }}</p>
                <label class="field @error('carType') err @enderror"><span>{{ __('checkout.car_type') }} *</span><input wire:model="carType" maxlength="40">@error('carType')<small class="field-err">{{ $message }}</small>@enderror</label>
                <label class="field @error('carColor') err @enderror"><span>{{ __('checkout.car_color') }} *</span><input wire:model="carColor" maxlength="40">@error('carColor')<small class="field-err">{{ $message }}</small>@enderror</label>
              </div>
            @else
              @if (in_array('delivery', $methods, true))
              <label class="rcard"><input type="radio" name="method" value="delivery" wire:model.live="method"><span class="rc-t"><b>{{ __('checkout.delivery') }}</b><small>
                @if ($savedAddress && $totals['blocked']) {{ $totals['blocked'] }}
                @elseif ($savedAddress && $channel === 'delivery') {{ $deliveryType === 'fast' ? __('checkout.arrives_in', ['range' => $totals['eta']]) : __('checkout.normal_when') }}
                @else {{ __('checkout.delivery_l') }}
                @endif
              </small></span></label>
              @endif
              @if (in_array('pickup', $methods, true))
              <label class="rcard"><input type="radio" name="method" value="pickup" wire:model.live="method"><span class="rc-t"><b>{{ __('checkout.pickup') }}</b><small>{{ __('checkout.pickup_l') }}</small></span></label>
              @endif
              @error('method')<small class="field-err">{{ $message }}</small>@enderror
              @if ($channel === 'delivery')
                <button type="button" class="addr-row" wire:click="openAddress">
                  <span class="pin" aria-hidden="true">📍</span>
                  <span><b>{{ __('checkout.address') }}</b><small>
                    @if ($savedAddress)
                      <bdi>{{ $savedAddress['building'] }}</bdi>، <bdi>{{ $savedAddress['street'] }}</bdi>، {{ __('checkout.floor') }} <bdi>{{ $savedAddress['floor'] }}</bdi>
                    @else
                      {{ __('checkout.address_tap') }}
                    @endif
                  </small></span>
                  <span class="link-btn">{{ $savedAddress ? __('checkout.change') : '+' }}</span>
                </button>
                <h2 class="co-h2">{{ __('checkout.type_h') }}</h2>
                @foreach ($types as $type)
                  {{-- A price shows only for the kind the customer picked, once the place is known. A refused fast delivery keeps its message and cannot be pressed again --}}
                  @php($refused = $type === 'fast' && $fastRefused)
                  @php($quote = $deliveryType === $type || $refused ? ($quotes[$type] ?? null) : null)
                  <label @class(['rcard', 'off' => $refused]) wire:key="type-{{ $type }}"><input type="radio" name="deliveryType" value="{{ $type }}" wire:model.live="deliveryType" @disabled($refused)><span class="rc-t"><b>@if ($type === 'fast')<span aria-hidden="true">⚡</span> @endif{{ __('checkout.'.$type) }}</b><small>
                    @if ($quote?->problem) <span class="blocked">{{ $quote->problem }}</span>
                    @elseif ($quote) {{ $quote->arrival() ? __('checkout.arrives_in', ['range' => $quote->arrival()]) : __('checkout.normal_when') }}
                    @else {{ __($savedAddress ? 'checkout.type_tap' : 'checkout.delivery_l') }}
                    @endif
                  </small></span>@if ($quote?->available())<span class="x">{{ $money($quote->fee) }}</span>@endif</label>
                @endforeach
                @error('savedAddress') <p class="field-err">{{ $message }}</p> @enderror
              @endif
            @endif

            <label class="field"><span>{{ __('checkout.notes') }}</span><textarea wire:model="notes" maxlength="500"></textarea></label>
            <div class="coupon"><input wire:model="coupon" placeholder="{{ __('checkout.coupon') }}" aria-label="{{ __('checkout.coupon') }}"><button type="button" class="btn outline sm" wire:click="applyCoupon">{{ __('checkout.apply') }}</button></div>
            @error('coupon') <p class="field-err">{{ $message }}</p> @enderror

            @if ($loyalty = $this->loyalty)
              <h2 class="co-h2">{{ __('loyalty.title') }}</h2>
              <p class="hint">{{ __('loyalty.balance_n', ['n' => $loyalty['balance']]) }}</p>
              @if ($loyalty['value'] || $loyalty['rewards'] || $loyalty['gifts'])
                <button type="button" @class(['btn', 'block', 'soft' => ! $usePoints, 'outline' => $usePoints]) wire:click="togglePoints" aria-expanded="{{ $usePoints ? 'true' : 'false' }}">{{ __($usePoints ? 'loyalty.keep' : 'loyalty.use') }}</button>
              @endif
              @if ($usePoints)
                <div class="pts">
                  @if ($value = $loyalty['value'])
                    <label @class(['rcard', 'off' => ! $value['ok']])>
                      <input type="radio" name="reward" value="{{ \App\Shop\Loyalty::POINTS }}" wire:model.live="reward" @disabled(! $value['ok'])>
                      <span class="rc-t"><b>{{ __('loyalty.use_points') }}</b><small>
                        @if ($value['missing']) {{ __('loyalty.missing', ['n' => $value['missing']]) }}
                        @elseif (! $value['ok']) {{ __('loyalty.too_big') }}
                        @else {{ __('loyalty.rule', ['n' => $value['unit'], 'reward' => __('loyalty.off', ['amount' => $money(\App\Shop\Loyalty::worth($value['unit']))])]) }}
                        @endif
                      </small></span>
                      @if ($reward === \App\Shop\Loyalty::POINTS && $totals['points_used'])<span class="x">−{{ $money($totals['discount']) }}</span>@endif
                    </label>
                    @if ($value['ok'] && $reward === \App\Shop\Loyalty::POINTS)
                      <label @class(['field', 'err' => ! $totals['points_used']])><span>{{ __('loyalty.how_many') }}</span>
                        <input type="number" inputmode="numeric" dir="ltr" min="{{ $value['min'] }}" max="{{ $value['max'] }}" step="{{ $value['unit'] }}" wire:model.live.debounce.400ms="points"></label>
                      <p @class(['hint' => $totals['points_used'], 'field-err' => ! $totals['points_used']])>{{ __('loyalty.how_many_l', ['min' => $value['min'], 'max' => $value['max']]) }}@if ($value['unit'] > 1) {{ __('loyalty.by_units', ['n' => $value['unit']]) }}@endif</p>
                      @if ((int) $points !== $value['max'])<button type="button" class="btn outline xs" wire:click="$set('points', {{ $value['max'] }})">{{ __('loyalty.use_max', ['n' => $value['max']]) }}</button>@endif
                    @endif
                  @endif
                  @foreach ($loyalty['rewards'] as $offer)
                    <label @class(['rcard', 'off' => ! $offer['ok']]) wire:key="reward-{{ $offer['id'] }}">
                      <input type="radio" name="reward" value="{{ $offer['id'] }}" wire:model.live="reward" @disabled(! $offer['ok'])>
                      <span class="rc-t"><b>{{ $offer['label'] }}</b><small>
                        {{ __('loyalty.points_n', ['n' => $offer['points']]) }}
                        @if ($offer['missing']) ({{ __('loyalty.missing', ['n' => $offer['missing']]) }})
                        @elseif ($offer['too_big']) ({{ __('loyalty.too_big') }})
                        @endif
                      </small></span>
                      @if ($offer['ok'])<span class="x">−{{ $money($offer['discount']) }}</span>@endif
                    </label>
                  @endforeach
                  @foreach ($loyalty['gifts'] as $offer)
                    <label @class(['rcard', 'off' => ! $offer['ok']]) wire:key="gift-{{ $offer['id'] }}">
                      <input type="radio" name="reward" value="{{ $offer['id'] }}" wire:model.live="reward" @disabled(! $offer['ok'])>
                      <span class="rc-t"><b>{{ $offer['label'] }}</b><small>
                        {{ __('loyalty.points_n', ['n' => $offer['points']]) }}
                        @if ($offer['missing']) ({{ __('loyalty.missing', ['n' => $offer['missing']]) }}) @endif
                      </small></span>
                      <span class="x">🎁 {{ __('loyalty.gift') }}</span>
                    </label>
                  @endforeach
                  @if ($totals['points_used'])<p class="hint">{{ __('loyalty.left_n', ['n' => $totals['points_left']]) }}</p>@endif
                </div>
              @endif
              <p class="hint">{{ __('loyalty.will_earn', ['n' => \App\Shop\Loyalty::pointsFor($totals['subtotal'] - $totals['discount'])]) }}</p>
              @error('reward') <p class="field-err">{{ $message }}</p> @enderror
            @endif

            <h2 class="co-h2">{{ __('checkout.pay_h') }}</h2>
            @foreach ($this->paymentOptions() as $key)
              <label class="rcard"><input type="radio" name="payment" value="{{ $key }}" wire:model.live="payment"><span class="rc-t"><b>{{ __('checkout.pay_'.$key) }}</b><small>{{ __('checkout.pay_'.$key.'_l') }}</small></span></label>
              @if ($key === 'cliq' && $payment === 'cliq')
                <div class="co-box cliq-box">
                  <p>{{ __('checkout.cliq_alias') }} <b dir="ltr">{{ config('shop.payments.cliq.alias') }}</b></p>
                  @if (config('shop.payments.cliq.account_name'))
                    <p>{{ __('checkout.cliq_name') }} <b>{{ config('shop.payments.cliq.account_name') }}</b></p>
                  @endif
                  <label class="field @error('receipt') err @enderror"><span>{{ __('checkout.cliq_file') }} *</span><input type="file" wire:model="receipt" accept="image/*,.pdf"></label>
                  <p class="hint" wire:loading wire:target="receipt">{{ __('checkout.uploading') }}</p>
                  @if ($receipt && ! $errors->has('receipt'))<p class="hint">✓ {{ $receipt->getClientOriginalName() }}</p>@endif
                  @error('receipt') <small class="field-err">{{ $message }}</small> @enderror
                </div>
              @endif
            @endforeach
            @error('payment') <p class="field-err">{{ $message }}</p> @enderror
          @endif
        </section>

        <aside class="co-side">
          <div class="sum-card"><h2>{{ __('checkout.summary') }}</h2>
            <div class="sum"><span>{{ __('checkout.subtotal') }}</span><b>{{ $money($totals['subtotal']) }}</b></div>
            <div class="sum"><span>{{ __('checkout.coupon_row') }}</span><span>—</span></div>
            <div class="sum"><span>{{ __('checkout.discounts') }}</span><span>{{ $money(0) }}</span></div>
            @if ($totals['points_used'])
              <div class="sum"><span>{{ __($totals['gift'] ? 'loyalty.line_gift' : 'loyalty.line', ['n' => $totals['points_used']]) }}</span><b>@if ($totals['gift']) {{ $totals['gift'] }} @else −{{ $money($totals['discount']) }} @endif</b></div>
              <div class="sum"><span>{{ __('loyalty.left_after') }}</span><span>{{ __('loyalty.points_n', ['n' => $totals['points_left']]) }}</span></div>
            @endif
            <div class="sum"><span>{{ __('checkout.shipping') }}</span><span>
              @if ($totals['blocked']) <span class="blocked">{{ __('checkout.not_here') }}</span>
              @elseif ($totals['fee'] === null) —
              @else {{ $money($totals['fee']) }}
              @endif
            </span></div>
            <div class="sum"><span>{{ $channel === 'delivery' ? __('checkout.eta') : __('checkout.prep_eta') }}</span><span>{{ $totals['eta'] }}</span></div>
            <div class="sum total"><span>{{ __('checkout.due') }}</span><span>{{ $money($totals['due']) }}</span></div>
          </div>
          @if ($step === 1)
            <button type="button" class="btn primary block" wire:click="proceed">{{ __('checkout.continue') }}</button>
          @elseif ($step === 2)
            <button type="button" class="btn primary block" wire:click="placeOrder" wire:loading.attr="disabled" @disabled($totals['blocked'] || ! $receiving)>{{ __('checkout.confirm_pay') }}</button>
            <p class="hint">{{ __('checkout.no_returns') }} <a href="{{ route('terms') }}#s6" target="_blank">{{ __('shop.terms') }}</a></p>
            @error('closed') <p class="field-err">{{ $message }}</p> @enderror
            <button type="button" class="btn outline block" wire:click="backToCart">{{ __('checkout.back_cart') }}</button>
          @endif
        </aside>
      </div>
    @endif

  {{-- Sign-in sheet (platform wording). The WhatsApp code comes in a later step. --}}
  <dialog class="sheet" wire:ignore.self x-data="{ open: $wire.$entangle('signInOpen') }"
          x-effect="open ? ($el.open || $el.showModal()) : ($el.open && $el.close())" @close="open = false">
    <form class="sh-in" wire:submit="signIn" novalidate>
      <div class="sh-top"><h2 class="sh-h">{{ __('checkout.signin') }}</h2><button type="button" class="ghost" @click="open = false" aria-label="{{ __('shop.close') }}">✕</button></div>
      <p class="hint">{{ __('checkout.signin_l') }}</p>
      <label class="field @error('name') err @enderror"><span>{{ __('checkout.name') }}</span><input wire:model="name" autocomplete="name">@error('name')<small class="field-err">{{ $message }}</small>@enderror</label>
      <label class="field @error('phone') err @enderror"><span>{{ __('checkout.phone') }}</span><input wire:model="phone" inputmode="tel" autocomplete="tel" placeholder="07XXXXXXXX" dir="ltr">@error('phone')<small class="field-err">{{ $message }}</small>@enderror</label>
      <button type="button" class="btn outline sm block" disabled>{{ __('checkout.send_code') }}</button>
      <label class="field" style="margin-top:12px"><span>{{ __('checkout.code') }}</span><input inputmode="numeric" maxlength="6" dir="ltr" disabled></label>
      <p class="dev-note" style="margin:0 0 10px">{{ __('checkout.signin_dev') }}</p>
      <button type="submit" class="btn primary block">{{ __('checkout.signin_go') }}</button>
      <p class="hint" style="margin-top:10px">{{ __('checkout.signin_auto') }}</p>
    </form>
  </dialog>

  @if (in_array('delivery', $methods, true))
  {{-- Address sheet: the customer moves the Google map under the pin, searches or uses their location (resources/js/address-map.js); the distance is a demo slider while the Google keys are empty --}}
  <dialog class="sheet" wire:ignore.self x-data="{ open: $wire.$entangle('addressOpen') }"
          x-effect="open ? ($el.open || $el.showModal()) : ($el.open && $el.close())" @close="open = false">
    <form class="sh-in" wire:submit="saveAddress" novalidate>
      <div class="sh-top"><h2 class="sh-h">{{ __('checkout.addr_add') }}</h2><button type="button" class="ghost" @click="open = false" aria-label="{{ __('shop.close') }}">✕</button></div>
      @if ($mapOn)
        <div x-data="addressMap(@js([
            'key' => config('services.google_maps.browser_key'), 'lang' => app()->getLocale(),
            'shop' => ['lat' => (float) config('shop.delivery.origin.lat'), 'lng' => (float) config('shop.delivery.origin.lng')],
            'texts' => ['failed' => __('checkout.map_failed'), 'denied' => __('checkout.map_denied'), 'none' => __('checkout.map_none')],
        ]))" x-effect="$wire.addressOpen && start()">
          <div wire:ignore>
            <div class="map-find">
              <label class="search"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg><input type="search" x-model="query" @input.debounce.400ms="search()" @keydown.enter.prevent="results.length ? pick(results[0]) : search()" @keydown.escape.prevent.stop="results = []" autocomplete="off" placeholder="{{ __('checkout.addr_search') }}" aria-label="{{ __('checkout.addr_search') }}"></label>
              <ul class="map-res" x-show="results.length" x-cloak>
                <template x-for="result in results" :key="result.id"><li><button type="button" @click="pick(result)"><b x-text="result.main"></b><small x-text="result.sub"></small></button></li></template>
              </ul>
            </div>
            <button type="button" class="btn outline sm block" @click="locate()" :disabled="locating">◎ {{ __('checkout.use_loc') }}</button>
            <div class="map-box"><div class="map-g" x-ref="map"></div><svg class="map-pin" width="34" height="44" viewBox="0 0 34 44" aria-hidden="true"><path d="M17 43S32 27 32 16.5a15 15 0 0 0-30 0C2 27 17 43 17 43Z" fill="#B8345C" stroke="#fff" stroke-width="2"/><circle cx="17" cy="16.5" r="5.5" fill="#fff"/></svg></div>
            <p class="field-err" x-show="message" x-text="message" role="alert" x-cloak></p>
          </div>
          <p class="hint" wire:loading wire:target="setPoint">{{ __('checkout.map_measuring') }}</p>
          @unless ($point)<p class="hint" wire:loading.remove wire:target="setPoint">{{ __('checkout.map_hint') }}</p>@endunless
        </div>
      @else
        <div class="map-ph">{{ __('checkout.map_ph') }}</div>
        @if (config('shop.delivery.demo_distance'))
          <div class="dist"><span>{{ __('checkout.demo_dist') }}</span><input type="range" min="0.5" max="160" step="0.5" wire:model.live="address.km"><b>{{ $address['km'] }} {{ __('shop.km') }}</b></div>
        @endif
      @endif
      @if ($mapOn ? $point : config('shop.delivery.demo_distance'))
        <p class="hint" @if ($mapOn) wire:loading.remove wire:target="setPoint" @endif>
          @php($quote = $this->draftQuote())
          {{ __('checkout.'.$quote->type) }}: @if ($quote->available())<b>{{ $money($quote->fee) }}</b>@if ($quote->arrival()) — <b>{{ $quote->arrival() }}</b>@endif @else <span class="blocked">{{ $quote->problem }}</span>@endif
        </p>
      @endif
      @error('point') <p class="field-err" role="alert">{{ $message }}</p> @enderror
      <h3 class="co-h3">{{ __('checkout.addr_h') }}</h3><p class="hint">{{ __('checkout.addr_req') }}</p>
      @foreach (['building', 'street', 'apartment', 'floor'] as $field)
        <label class="field @error('address.'.$field) err @enderror"><span>{{ __('checkout.'.$field) }} *</span><input wire:model="address.{{ $field }}">@error('address.'.$field)<small class="field-err">{{ $message }}</small>@enderror</label>
      @endforeach
      <label class="field"><span>{{ __('checkout.directions') }}</span><textarea wire:model="address.directions" maxlength="300"></textarea></label>
      <button type="submit" class="btn primary block">{{ __('checkout.addr_save') }}</button>
    </form>
  </dialog>
  @endif
</main>
