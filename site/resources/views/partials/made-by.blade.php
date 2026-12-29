{{-- Baianati's "powered by" logo, the last thing on every page: the storefront, the team's screens and the web admin. It stands on
     the page itself: white letters on dark pages, its own colours on light ones. $adaptive is for the web admin, which
     can be light or dark. The styles are inline because the admin does not load the site's CSS. --}}
@php
    $adaptive ??= false;
    $logos = $adaptive ? ['baianati' => 'on-light', 'baianati-light' => 'on-dark'] : ['baianati-light' => ''];
@endphp
@if ($adaptive)
  <style>.made-by .on-dark,.dark .made-by .on-light{display:none}.dark .made-by .on-dark{display:block}</style>
@endif
<div class="made-by" style="display:flex;justify-content:center;padding:20px 16px 24px">
  @foreach ($logos as $file => $class)
    <img class="{{ $class }}" src="{{ asset('images/site/'.$file.'.png') }}" alt="Powered by Baianati — Information Technology Services" width="800" height="305" loading="lazy" style="width:200px;height:auto">
  @endforeach
</div>
