<footer class="foot">
  <div class="wrap foot-in">
    <img class="foot-logo" src="{{ asset('images/site/wordmark-white.png') }}" alt="Flò.Rista" width="160" height="41">
    <div>
      <p class="foot-tag">{{ config('shop.tagline.'.app()->getLocale()) }}</p>
      <p><span>{{ config('shop.contact.address.'.app()->getLocale()) }}</span></p>
      <p><span>@foreach (config('shop.contact.phones') as $phone)<a href="tel:{{ $phone }}" dir="ltr">{{ $phone }}</a>@if (! $loop->last) · @endif @endforeach</span> · <a href="mailto:{{ config('shop.contact.email') }}">{{ config('shop.contact.email') }}</a></p>
      <p class="foot-links"><a href="{{ config('shop.contact.instagram') }}" target="_blank" rel="noopener">{{ __('words.instagram') }}</a> · <a href="{{ config('shop.contact.facebook') }}" target="_blank" rel="noopener">{{ __('words.facebook') }}</a> · <a href="{{ config('shop.contact.whatsapp') }}" target="_blank" rel="noopener">{{ __('words.whatsapp') }}</a></p>
      <p class="foot-links"><a href="{{ route('about') }}">{{ __('shop.nav_about') }}</a> · <a href="{{ route('contact') }}">{{ __('shop.nav_contact') }}</a> · <a href="{{ route('terms') }}">{{ __('shop.terms') }}</a> · <a href="{{ route('privacy') }}">{{ __('shop.privacy') }}</a></p>
    </div>
  </div>
  <p class="small wrap foot-copy">© {{ date('Y') }} {{ config('shop.name.'.app()->getLocale()) }} · Baianati · {{ __('shop.rights') }}</p>
  @include('partials.made-by')
</footer>
