<section class="trk-card ord-rate" id="rate">
  <h2 class="co-h2">{{ __('orders.rate_h') }}</h2>
  @if ($review)
    <p class="rv-stars" role="img" aria-label="{{ __('shop.rv_stars', ['n' => $review->rating]) }}">{{ str_repeat('★', $review->rating) }}<i>{{ str_repeat('★', 5 - $review->rating) }}</i></p>
    @if ($review->text !== '')<p>{{ $review->text }}</p>@endif
    <p class="hint" role="status">{{ __('orders.rate_thanks') }}</p>
  @else
    <form class="rv-form" wire:submit="send" novalidate>
      <fieldset class="rv-rate"><legend>{{ __('orders.rate_l') }}</legend>
        @foreach ([5, 4, 3, 2, 1] as $n)
          <input type="radio" name="rating" id="ordR{{ $n }}" value="{{ $n }}" wire:model="rating"><label for="ordR{{ $n }}" aria-label="{{ __('shop.rv_stars', ['n' => $n]) }}">★</label>
        @endforeach
      </fieldset>
      @error('rating')<small class="field-err">{{ $message }}</small>@enderror
      <label class="field"><span>{{ __('orders.rate_text') }}</span><textarea wire:model="text" rows="3" maxlength="400"></textarea>@error('text')<small class="field-err">{{ $message }}</small>@enderror</label>
      <button class="btn primary block" type="submit" wire:loading.attr="disabled">{{ __('orders.rate_send') }}</button>
    </form>
  @endif
</section>
