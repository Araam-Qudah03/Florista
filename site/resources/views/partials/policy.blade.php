{{-- A policy page: introduction, contents, then the titled sections of lang/*/pages.php --}}
<main class="pg">
  <article class="wrap legal">
    <h1 class="d-m">{{ $policy['title'] }}</h1>
    <p>{{ $policy['intro'] }}</p>
    <p class="legal-date">{{ __('pages.policy_updated') }}</p>
    <nav class="legal-toc" aria-labelledby="toc">
      <h2 id="toc">{{ __('pages.policy_contents') }}</h2>
      <ul>
        @foreach ($policy['sections'] as $section)
          <li><a href="#s{{ $loop->iteration }}">{{ $section['title'] }}</a></li>
        @endforeach
      </ul>
    </nav>
    @foreach ($policy['sections'] as $section)
      <section id="s{{ $loop->iteration }}">
        <h2>{{ $section['title'] }}</h2>
        @foreach ($section['text'] as $text)
          @if ($text === '@contact')
            <p>{{ config('shop.name.'.app()->getLocale()) }} — {{ config('shop.contact.address.'.app()->getLocale()) }}</p>
            <p>
              @foreach (config('shop.contact.phones') as $phone)<a href="tel:{{ $phone }}" dir="ltr">{{ $phone }}</a>@if (! $loop->last) · @endif @endforeach
              · <a href="mailto:{{ config('shop.contact.email') }}" dir="ltr">{{ config('shop.contact.email') }}</a>
            </p>
          @elseif ($text === '@wrong')
            <p>{{ config('shop.policies.wrong_order.'.app()->getLocale()) }}</p>
          @else
            <p>{{ $text }}</p>
          @endif
        @endforeach
      </section>
    @endforeach
  </article>
</main>
