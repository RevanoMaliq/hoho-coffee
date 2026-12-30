<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <meta name="robots" content="noindex, nofollow">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <meta name="theme-color" content="#788c6d">
  <title>Masuk, kelola HOHO Coffee</title>
  <link rel="icon" href="/favicon.svg" type="image/svg+xml">
  @vite(['resources/kelola/kelola.css', 'resources/kelola/kelola.tsx'])
</head>
<body class="masuk">
@if (config('hoho.prototype'))<aside class="pita" aria-label="Keterangan prototipe">Prototipe independen oleh Revano Maliq, bukan situs resmi HOHO Coffee.</aside>@endif
@php $gambar = 'gerai-'.(now()->hour >= 17 || now()->hour < 5 ? 'malam' : 'siang'); @endphp
<picture class="masuk-gambar" aria-hidden="true">
  <source media="(max-width: 999.98px)" srcset="{{ App\Support\Artwork::srcset($gambar.'-tegak') }}" sizes="100vw">
  <img src="{{ App\Support\Artwork::url($gambar.'-lebar') }}" srcset="{{ App\Support\Artwork::srcset($gambar.'-lebar') }}" sizes="160vw" alt="">
</picture>
<main>
  <div>
    <h1>Masuk ke panel</h1>
    <p>Untuk pemilik, admin, dan barista.</p>
    <form class="formulir" method="post" action="{{ route('kelola.masuk.kirim') }}">
      @csrf
      <x-kelola.isian nama="email" label="Email" jenis="email" autocomplete="username" required autofocus />
      <x-kelola.isian nama="password" label="Kata sandi" jenis="password" autocomplete="current-password" required />
      <button class="tombol tombol-utama tombol-besar">Masuk</button>
    </form>
  </div>
  @if (config('hoho.prototype') && app()->environment('local'))
    <div class="masuk-contoh">
      <h2>Coba sebagai</h2>
      <ul>
        @foreach (['pemilik' => 'Pemilik', 'admin' => 'Admin', 'tunjungan' => 'Barista Tunjungan'] as $akun => $sebutan)
          <li><button type="button" data-akun="{{ $akun }}@contoh.test" data-sandi="{{ config('hoho.demo_password') }}">{{ $sebutan }}</button></li>
        @endforeach
      </ul>
    </div>
  @endif
</main>
<div class="kabar-server" id="kabar" role="status" @if (session('kabar')) data-pesan="{{ session('kabar') }}" @endif></div>
</body>
</html>
