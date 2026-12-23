@extends('layouts.shop', ['title' => __('pages.terms.title'), 'page' => 'terms'])

@section('content')
<main class="pg">
  <article class="wrap legal">
    <h1 class="d-m">{{ __('pages.terms.title') }}</h1>
    <p>{{ __('pages.terms.intro') }}</p>
    <ul>
      @foreach (__('pages.terms.items') as $item)
        <li>{{ $item }}</li>
      @endforeach
    </ul>
    <p>{{ __('pages.terms.outro') }}</p>
  </article>
</main>
@endsection
