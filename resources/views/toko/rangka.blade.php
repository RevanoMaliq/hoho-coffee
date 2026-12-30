@php
    $prototipe = config('hoho.prototype');
    $judul = ($title ? "{$title} | " : '').'HOHO Coffee'.($prototipe ? ' (prototipe)' : ($title ? '' : ' Surabaya'));
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>{{ $judul }}</title>
<meta name="description" content="{{ $description }}">
@if ($prototipe || $private)
<meta name="robots" content="noindex, nofollow">
@else
<link rel="canonical" href="{{ url()->current() }}">
@endif
<meta property="og:type" content="website">
<meta property="og:locale" content="id_ID">
<meta property="og:url" content="{{ url()->current() }}">
<meta property="og:title" content="{{ $judul }}">
<meta property="og:description" content="{{ $description }}">
<meta property="og:image" content="{{ asset($prototipe ? 'gambar/bagikan-prototipe.jpg' : 'gambar/bagikan.jpg') }}">
<meta property="og:image:width" content="1200"><meta property="og:image:height" content="630">
<meta name="twitter:card" content="summary_large_image">
<meta name="theme-color" content="#788c6d">
<meta name="format-detection" content="telephone=no">
<link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
<link rel="alternate icon" href="{{ asset('favicon.ico') }}">
<link rel="apple-touch-icon" href="{{ asset('ikon/180.png') }}">
<link rel="manifest" href="{{ route('manifest') }}">
<link rel="preload" href="{{ Vite::asset('resources/huruf/ruma.woff2') }}" as="font" type="font/woff2" crossorigin>
@vite('resources/app/main.tsx')
<noscript><style>.pembuka{display:none}</style></noscript>
@stack('kepala')
</head>
<body>
<div id="app">
@hasSection('muka')
@yield('muka')
@else
<div class="pembuka" aria-hidden="true"><span class="merek">HOHO <span>COFFEE</span></span></div>
@endif
<div class="awal">
@if ($prototipe)
<p>Prototipe independen, bukan situs resmi HOHO Coffee.</p>
@endif
@yield('isi')
<nav aria-label="Menu utama"><a href="{{ route('beranda') }}">Halaman depan</a> <a href="{{ route('pesan') }}">Pesan</a> <a href="{{ route('menu') }}">Menu</a> <a href="{{ route('gerai') }}">Gerai</a></nav>
<noscript><p>Untuk memesan, nyalakan JavaScript di perambanmu. Kamu juga bisa menghubungi gerai lewat WhatsApp di halaman gerai.</p></noscript>
</div>
</div>
<script type="application/json" id="awal" data-waktu="{{ now()->toIso8601String() }}">{!! $catalog !!}</script>
</body>
</html>
