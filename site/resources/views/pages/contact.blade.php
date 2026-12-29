@extends('layouts.shop', ['title' => __('pages.contact.title'), 'page' => 'contact'])

@section('content')
<main class="pg">
  <section class="pg-hero" style="background-image:url('{{ asset('images/banners/contact-hero.webp') }}')">
    <div class="wrap">
      <p class="mp-eyebrow">{{ __('shop.nav_contact') }}</p>
      <h1 class="d-l">{{ __('pages.contact.headline') }}</h1>
      <p class="lead">{{ __('pages.contact.intro') }}</p>
    </div>
  </section>

  <div class="wrap pg-body pg-split pg-contact">
    <div class="pg-list">
      @foreach (config('shop.contact.phones') as $phone)
        <a class="pg-card pg-line" href="tel:{{ $phone }}"><span>{{ __('pages.contact.phone') }}</span><b dir="ltr">{{ $phone }}</b></a>
      @endforeach
      <a class="pg-card pg-line" href="{{ config('shop.contact.whatsapp') }}" target="_blank" rel="noopener"><span>{{ __('pages.contact.whatsapp') }}</span><b dir="ltr">{{ preg_replace(['/\D/', '/^962/'], ['', '0'], (string) parse_url((string) config('shop.contact.whatsapp'), PHP_URL_PATH)) }}</b></a>
      <a class="pg-card pg-line" href="mailto:{{ config('shop.contact.email') }}"><span>{{ __('pages.contact.email') }}</span><b class="pg-break">{{ config('shop.contact.email') }}</b></a>
      <div class="pg-card pg-line"><span>{{ __('pages.contact.location') }}</span><b>{{ config('shop.contact.address.'.app()->getLocale()) }}</b></div>
      <div class="pg-card">
        <span class="pg-k">{{ __('pages.contact.social') }}</span>
        <p class="pg-social"><a href="{{ config('shop.contact.instagram') }}" target="_blank" rel="noopener">{{ __('words.instagram') }}</a><a href="{{ config('shop.contact.facebook') }}" target="_blank" rel="noopener">{{ __('words.facebook') }}</a></p>
      </div>
    </div>

    <livewire:contact-form />
  </div>
</main>
@endsection
