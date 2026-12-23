<form class="sh-in rv-form" wire:submit="send" novalidate>
  <div class="sh-top"><h2 class="sh-h">{{ __('shop.rv_title') }}</h2><button type="button" class="ghost" data-close aria-label="{{ __('shop.close') }}">✕</button></div>
  @if ($sent)
    <p class="ok-box" role="status">{{ __('shop.rv_thanks') }}</p>
  @else
    <label class="field @error('name') err @enderror"><span>{{ __('shop.rv_name') }}</span><input wire:model="name" maxlength="40" autocomplete="given-name">@error('name')<small class="field-err">{{ $message }}</small>@enderror</label>
    <fieldset class="rv-rate"><legend>{{ __('shop.rv_rating') }}</legend>
      @foreach ([5, 4, 3, 2, 1] as $n)
        <input type="radio" id="rvR{{ $n }}" value="{{ $n }}" wire:model="rating"><label for="rvR{{ $n }}" aria-label="{{ __('shop.rv_stars', ['n' => $n]) }}">★</label>
      @endforeach
    </fieldset>
    <label class="field @error('text') err @enderror"><span>{{ __('shop.rv_text') }}</span><textarea wire:model="text" rows="4" maxlength="400"></textarea>@error('text')<small class="field-err">{{ $message }}</small>@enderror</label>
    <button class="btn primary block" type="submit" wire:loading.attr="disabled">{{ __('shop.rv_send') }}</button>
  @endif
</form>
