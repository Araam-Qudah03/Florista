@extends('layouts.shop', ['title' => __('pages.privacy.title'), 'page' => 'privacy'])

@section('content')
<main class="pg">
  <article class="wrap legal">
    <h1 class="d-m">{{ __('pages.privacy.title') }}</h1>
    <p>{{ __('pages.privacy.intro') }}</p>
    <p>{{ __('pages.privacy.collect') }}</p>
    <ul>
      @foreach (__('pages.privacy.items') as $item)
        <li>{{ $item }}</li>
      @endforeach
    </ul>
    @foreach (__('pages.privacy.paras') as $para)
      <p>{{ $para }}</p>
    @endforeach
  </article>
</main>
@endsection
