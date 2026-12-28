{{-- Advance booking (the approved prototype's booking.html): product, typed date, free times, name and phone --}}
<div>
@if ($booking)
  <section class="bk-card bk-done" role="status">
    <span class="bk-check" aria-hidden="true">✓</span>
    <h1 class="d-m">{{ __('booking.done') }}</h1>
    <p class="muted">{{ __('booking.done_sub') }}</p>
    <dl class="bk-sum">
      <div><dt>{{ __('booking.reference') }}</dt><dd dir="ltr">{{ $booking->reference }}</dd></div>
      <div><dt>{{ __('booking.product') }}</dt><dd>{{ $booking->productName() }}</dd></div>
      <div><dt>{{ __('booking.when') }}</dt><dd>{{ $booking->whenLabel() }}</dd></div>
      <div><dt>{{ __('booking.status_h') }}</dt><dd>{{ __('booking.waiting') }}</dd></div>
    </dl>
    <a class="btn primary sm" href="{{ route('menu') }}">{{ __('booking.more') }}</a>
  </section>
@else
  <div class="bk-head">
    <p class="mp-eyebrow">{{ __('booking.title') }}</p>
    <h1 class="d-l">{{ $product->tr('name') }}</h1>
    <p class="muted">{{ __('booking.intro') }}</p>
  </div>
  <div class="bk-grid">
    <aside class="bk-card bk-prod">
      <img src="{{ $product->imageUrl() }}" alt="{{ $product->tr('name') }}" width="320" height="320">
      <div class="bk-price">@include('partials.price', ['product' => $product])</div>
      <a class="bk-change" href="{{ route('menu') }}#cat-{{ $product->category_id }}">{{ __('booking.change_product') }}</a>
    </aside>

    <form class="bk-card bk-form" wire:submit="send" novalidate>
      <h2 class="bk-step"><i>1</i>{{ __('booking.step_date') }}</h2>
      <label class="field bk-date @error('dateText') err @enderror"><span>{{ __('booking.date') }} *</span>
        <input type="text" id="bkDate" wire:model.live.debounce.700ms="dateText" inputmode="text" autocomplete="off" maxlength="16" dir="ltr" placeholder="{{ today()->addDays(7)->format('d/m/Y') }}" aria-describedby="bkDateMsg" required>
      </label>
      <p id="bkDateMsg" aria-live="polite" @class(['bk-date-msg', 'err' => $errors->has('dateText'), 'ok' => $day && ! $errors->has('dateText')])>
        @error('dateText') {{ $message }} @else {{ $day ? __('booking.date_ok', ['day' => \App\Models\Booking::dayLabel($day)]) : __('booking.date_hint', ['date' => today()->addDays(7)->format('d/m/Y')]) }} @enderror
      </p>

      <h2 class="bk-step"><i>2</i>{{ __('booking.step_time') }}</h2>
      @if (! $day)
        <p class="muted">{{ __('booking.type_first') }}</p>
      @elseif (! collect($times)->contains('state', 'free'))
        <p class="muted">{{ __('booking.none_left') }}</p>
      @else
        <div class="bk-slots" role="group" aria-label="{{ __('booking.step_time') }}">
          @foreach ($times as $slot)
            <button type="button" wire:key="t-{{ $slot['time'] }}" wire:click="pick('{{ $slot['time'] }}')" @class(['bk-slot', $slot['state'], 'on' => $time === $slot['time']]) aria-pressed="{{ $time === $slot['time'] ? 'true' : 'false' }}" @disabled($slot['state'] !== 'free')><b>{{ $slot['label'] }}</b><small>{{ __('booking.state.'.$slot['state']) }}</small></button>
          @endforeach
        </div>
      @endif
      @error('time') <p class="field-err bk-err" role="alert">{{ $message }}</p> @enderror

      <h2 class="bk-step"><i>3</i>{{ __('booking.step_info') }}</h2>
      <div class="bk-fields">
        <label class="field @error('name') err @enderror"><span>{{ __('booking.name') }} *</span>
          <input type="text" wire:model="name" autocomplete="name" maxlength="80" required>
          @error('name') <small class="field-err">{{ $message }}</small> @enderror
        </label>
        <label class="field @error('phone') err @enderror"><span>{{ __('booking.phone') }} *</span>
          <input type="tel" wire:model="phone" inputmode="tel" autocomplete="tel" maxlength="20" dir="ltr" placeholder="07XXXXXXXX" required>
          @error('phone') <small class="field-err">{{ $message }}</small> @enderror
        </label>
        <label class="field bk-wide"><span>{{ __('booking.notes') }}</span>
          <textarea wire:model="notes" rows="3" maxlength="400" placeholder="{{ __('booking.notes_ph') }}"></textarea>
        </label>
      </div>
      <button class="btn primary bk-submit" type="submit" wire:loading.attr="disabled" wire:target="send">{{ __('booking.submit') }}</button>
    </form>
  </div>
@endif
</div>
