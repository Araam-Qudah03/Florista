@extends('layouts.shop', ['title' => __('pages.about.title'), 'page' => 'about'])

@section('content')
<main class="pg">
  <section class="pg-hero" style="background-image:url('{{ asset('images/banners/about-hero.webp') }}')">
    <div class="wrap">
      <p class="mp-eyebrow">{{ __('pages.about.title') }}</p>
      <h1 class="d-l">{{ __('pages.about.kicker') }}</h1>
      <p class="lead">{{ __('pages.about.intro') }}</p>
    </div>
  </section>

  <div class="wrap pg-body pg-split">
    <div class="pg-values">
      @foreach (__('pages.about.values') as $value)
        <div class="pg-card">
          <h2 class="pg-card-h">{{ $value['title'] }}</h2>
          <p>{{ $value['text'] }}</p>
        </div>
      @endforeach
    </div>
    <figure class="pg-photo">
      <img src="{{ asset('images/banners/about-image.webp') }}" alt="" loading="lazy">
      <figcaption><b>{{ __('pages.about.stat') }}</b><span>{{ __('pages.about.stat_text') }}</span></figcaption>
    </figure>
  </div>

  <div class="wrap pg-cta">
    <a class="btn primary" href="{{ route('menu') }}">{{ __('pages.about.cta') }}</a>
  </div>
</main>
@endsection
