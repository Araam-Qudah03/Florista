{{-- The home-page story (layout "stage" in data/scenes.json): a pinned bouquet that builds up while the visitor scrolls.
     Motion: resources/js/story.js. Reduced motion shows the static copy at the bottom of this partial. --}}
@php
    $sg = $stage['stage'] ?? [];
    $stageText = $stage['text'] ?? [];
    $stageButton = $stage['buttons'][0] ?? null;
    $stageUrl = route('menu').(isset($stageButton['category']) ? '#cat-'.$stageButton['category'] : '');
    $petalSpots = [[6, 44], [88, 42], [3, 70], [92, 68], [21, 87], [76, 92]];
    $sgDefs = [
        'ivory' => ['#b78162', '#f1caaa', '#fff7e4', '#f5d5b7', '#fff4db', '#bd8769'],
        'rose' => ['#995c46', '#eca381', '#ffdebf', '#f1b092', '#cb805f'],
        'fold' => ['#90553e', '#efc0a3', '#ffead2', '#ffe6ca', '#c58364'],
        'silk' => ['#472519', '#a25e30', '#efb569', '#fff0b2', '#ca8746', '#633017'],
        'sage' => ['#12281e', '#456341', '#94a478', '#c5caa1', '#556c49', '#142b21'],
    ];
    $wingStops = ['#d95718', '#ffbe49', '#fff3b0'];
@endphp
<section class="fl-story" id="entrance" aria-label="{{ __('shop.en_label') }}">
  <svg class="fl-defs" width="0" height="0" aria-hidden="true" focusable="false">
    <defs>
      @foreach ($sgDefs as $name => $colors)
        <linearGradient id="fl-{{ $name }}" x2="1" y2="{{ $name === 'silk' ? '.16' : '.32' }}">
          @foreach ($colors as $i => $color)
            <stop offset="{{ round($i / (count($colors) - 1), 4) }}" stop-color="{{ $color }}"/>
          @endforeach
        </linearGradient>
      @endforeach
      @foreach (['wing-l', 'wing-r'] as $wingId)
        <linearGradient id="fl-{{ $wingId }}" x1="0" x2="1" y1="1" y2="0">
          <stop stop-color="{{ $wingStops[0] }}"/><stop offset=".52" stop-color="{{ $wingStops[1] }}"/><stop offset="1" stop-color="{{ $wingStops[2] }}"/>
        </linearGradient>
      @endforeach
    </defs>
  </svg>

  <div class="fl-scene">
    <div class="fl-garden-frame" aria-hidden="true">
      <img class="fl-garden" src="{{ asset($sg['garden']) }}" alt="" fetchpriority="high" decoding="async">
    </div>
    <h1 class="fl-word">{{ $tx($stageText['title'] ?? null) }}</h1>
    <img class="fl-hero" src="{{ asset($sg['hero']) }}" srcset="{{ asset($sg['hero_small']) }} 820w, {{ asset($sg['hero']) }} 1536w" sizes="(max-width: 760px) 136vw, 68vw" alt="{{ $tx($sg['hero_alt'] ?? null) }}" fetchpriority="high">
    <img class="fl-macro" src="{{ asset($sg['macro']) }}" alt="" decoding="async">
    <div class="fl-title fl-composed">{{ $stageText['composed']['en'] ?? '' }}<span lang="ar">{{ $stageText['composed']['ar'] ?? '' }}</span></div>
    <div class="fl-title fl-bound">{{ $stageText['bound']['en'] ?? '' }}<span lang="ar">{{ $stageText['bound']['ar'] ?? '' }}</span></div>
    @include('partials.story-flowers', ['sg' => $sg])
    @foreach ($petalSpots as $i => [$left, $top])
      <i class="fl-petal{{ $i % 3 === 2 ? ' fl-petal-soft' : '' }}" style="left: {{ $left }}%; top: {{ $top }}%; transform: rotate({{ $i * 67 }}deg) scale({{ ($i % 3) * 0.3 + 0.6 }});"></i>
    @endforeach
    @for ($i = 0; $i < 18; $i++)
      <i class="fl-petal fl-petal-far{{ $i % 3 === 2 ? ' fl-petal-soft' : '' }}" style="left: {{ ($i * 37) % 100 }}%; top: {{ -15 - $i * 3 }}%; transform: rotate({{ ($i + 6) * 67 }}deg) scale({{ ($i % 3) * 0.3 + 0.6 }});"></i>
    @endfor
    @if ($stageButton)
      <a class="fl-cta fl-pill" href="{{ $stageUrl }}">{{ $tx($stageButton['label'] ?? null) }}</a>
    @endif
  </div>

  <div class="fl-static">
    <div class="fl-title fl-bound">{{ $stageText['bound']['en'] ?? '' }}<span lang="ar">{{ $stageText['bound']['ar'] ?? '' }}</span></div>
    @include('partials.story-flowers', ['sg' => $sg])
  </div>

  @include('partials.story-butterfly')
</section>
