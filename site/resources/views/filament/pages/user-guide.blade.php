<x-filament-panels::page>
  <style>
    .user-guide{max-width:820px;font-size:1.05rem;line-height:1.9;overflow-wrap:anywhere}
    .user-guide h2{font-size:1.45rem;font-weight:800;color:var(--primary-600);margin:2.2rem 0 .5rem;scroll-margin-top:5rem}
    .dark .user-guide h2{color:var(--primary-400)}
    .user-guide h3{font-size:1.15rem;font-weight:700;margin:1.2rem 0 .2rem}
    .user-guide p{margin:.3rem 0 .7rem}
    .user-guide ol,.user-guide ul{margin:.3rem 0 .8rem;padding-inline-start:1.6rem;list-style:disc}
    .user-guide ol{list-style:decimal}
    .user-guide li{margin:.3rem 0}
    .user-guide b{font-weight:700}
    .user-guide nav{border:1px solid color-mix(in srgb,currentColor 18%,transparent);border-radius:14px;padding:.6rem 1rem}
    .user-guide nav a{display:inline-block;padding:.25rem 0;font-weight:700;text-decoration:underline;text-underline-offset:4px}
    .user-guide table{width:100%;border-collapse:collapse;margin:.6rem 0 1rem}
    .user-guide th,.user-guide td{border:1px solid color-mix(in srgb,currentColor 18%,transparent);padding:.5rem .7rem;text-align:start;vertical-align:top}
    .user-guide th{background:color-mix(in srgb,currentColor 6%,transparent);font-weight:700;min-width:6.5rem}
    .user-guide .note{background:color-mix(in srgb,currentColor 7%,transparent);border-radius:12px;padding:.7rem 1rem;margin:.8rem 0}
  </style>
  {{-- Arabic whatever the panel's language: the shop's team reads it --}}
  <article class="user-guide" lang="ar" dir="rtl">{{ $this->guide() }}</article>
</x-filament-panels::page>
