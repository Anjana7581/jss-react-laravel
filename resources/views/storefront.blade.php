{{--
  Storefront shell. React (resources/js/store) draws everything inside #root.
  Admin panel pages do NOT use this file — they are still normal Blade pages.
--}}
@php
    $site = $bootstrap['site'];
    $p = $meta['product'];
@endphp
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  @include('layouts.meta-pixel')
  <meta name="csrf-token" content="{{ csrf_token() }}" />
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover" />
  <title>{{ $meta['title'] }}</title>
  <meta name="description" content="{{ $meta['description'] }}" />
  <meta name="theme-color" content="#0068E8" />
  <link rel="canonical" href="{{ url()->current() }}" />

  {{-- Favicon / app icons --}}
  <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('storefront/img/brand/icon-32.png') }}" />
  <link rel="icon" type="image/png" sizes="192x192" href="{{ asset('storefront/img/brand/icon-192.png') }}" />
  <link rel="apple-touch-icon" href="{{ asset('storefront/img/brand/icon-192.png') }}" />

  {{-- Open Graph / social share (WhatsApp, Facebook, etc.) --}}
  <meta property="og:type" content="{{ $meta['type'] }}" />
  <meta property="og:site_name" content="{{ $site['name'] }}" />
  <meta property="og:title" content="{{ $meta['og_title'] }}" />
  <meta property="og:description" content="{{ $meta['description'] }}" />
  <meta property="og:url" content="{{ url()->current() }}" />
  <meta property="og:image" content="{{ $meta['image'] }}" />
  <meta property="og:image:alt" content="{{ $p ? $p->name : $site['name'] }}" />
  <meta property="og:locale" content="en_IN" />
  <meta name="twitter:card" content="summary_large_image" />
  <meta name="twitter:title" content="{{ $meta['og_title'] }}" />
  <meta name="twitter:description" content="{{ $meta['description'] }}" />
  <meta name="twitter:image" content="{{ $meta['image'] }}" />
  @if ($p)
    <meta property="product:price:amount" content="{{ number_format($p->final_price, 2, '.', '') }}" />
    <meta property="product:price:currency" content="INR" />
    <meta property="product:availability" content="{{ $p->stock > 0 ? 'in stock' : 'out of stock' }}" />
    @if ($p->brand)<meta property="product:brand" content="{{ $p->brand->name }}" />@endif
    <script type="application/ld+json">{!! json_encode($meta['ld'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
  @endif

  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" />
  <link rel="stylesheet" href="{{ asset('storefront/css/styles.css') }}" />
  <link rel="stylesheet" href="{{ asset('storefront/css/orbit.css') }}?v=4" />

  {{-- Header / footer data for the first paint (React refreshes it when needed) --}}
  <script>window.__STORE__ = {!! json_encode($bootstrap, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) !!};</script>

  @viteReactRefresh
  @vite(['resources/js/store/main.jsx'])
</head>
<body>
  <div id="root"></div>
  <noscript>
    <p style="padding:40px;text-align:center;font-family:sans-serif">Please enable JavaScript to use {{ $site['name'] }}.</p>
  </noscript>
</body>
</html>
