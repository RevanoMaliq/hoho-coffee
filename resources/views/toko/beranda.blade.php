@extends('toko.rangka')
@use('App\Support\Artwork')
@if ($cover)
@push('kepala')
<link rel="preload" as="image" href="{{ Artwork::url($cover.'-tegak') }}" imagesrcset="{{ Artwork::srcset($cover.'-tegak') }}" imagesizes="100vw" media="(max-width: 699.98px)" fetchpriority="high">
<link rel="preload" as="image" href="{{ Artwork::url($cover.'-lebar') }}" imagesrcset="{{ Artwork::srcset($cover.'-lebar') }}" imagesizes="100vw" media="(min-width: 700px)" fetchpriority="high">
@endpush
{{-- Tampilan pertama yang langsung terbaca, sama susunannya dengan yang digambar aplikasi (resources/app/pages/Landing.tsx). --}}
@section('muka')
@if (config('hoho.prototype'))
<aside class="pita" aria-label="Keterangan prototipe">Prototipe, bukan situs resmi HOHO Coffee. <a href="{{ route('catatan') }}">Asal datanya</a></aside>
@endif
<header class="bilah-atas depan">
<a href="{{ route('beranda') }}" class="bilah-merek" aria-label="HOHO Coffee, ke halaman depan"><span class="merek">HOHO <span>COFFEE</span></span></a>
<nav aria-label="Bagian halaman"><a href="{{ route('menu') }}">Menu</a><a href="#suasana">Suasana</a><a href="#cara-pesan">Cara pesan</a><a href="{{ route('gerai') }}">Gerai</a></nav>
<a class="bilah-menu hanya-ponsel" href="{{ route('menu') }}">Menu</a>
<a class="tombol tombol-utama hanya-lebar" href="{{ route('pesan') }}">Pesan</a>
</header>
<section class="muka depan-isi" aria-label="HOHO Coffee">
<div class="muka-gambar"><span class="gerai-gambar" role="img" aria-label="Gambar tiga dimensi gerai Tunjungan"><picture><source media="(min-width: 700px)" srcset="{{ Artwork::srcset($cover.'-lebar') }}" sizes="100vw"><img src="{{ Artwork::url($cover.'-tegak') }}" srcset="{{ Artwork::srcset($cover.'-tegak') }}" sizes="100vw" width="900" height="1125" alt="" fetchpriority="high"></picture></span></div>
<div class="muka-teks">
<h1><b>HO</b>me away <span>from <b>HO</b>me</span></h1>
<div><p>Kopi, matcha, dan camilan di {{ terbilang($stores->count()) }} gerai di Surabaya. Pesan dari ponsel, lalu ambil tanpa antre, minum di meja, atau minta diantar.</p>
<div class="berjajar"><a class="tombol tombol-utama tombol-besar" href="{{ route('pesan') }}">Pesan sekarang</a><a class="tombol tombol-tipis tombol-besar" href="{{ route('menu') }}">Lihat menu</a></div></div>
</div>
</section>
<section class="bilah-pesan" aria-label="Pesan"><p><strong>{{ $shown->name }}</strong><span @class(['buka' => $status['open'], 'tutup' => ! $status['open']])>{{ $status['text'] }}</span></p><a class="tombol tombol-utama" href="{{ route('pesan') }}">Pesan</a></section>
@endsection
@endif
@section('isi')
@if (! $cover)
<h1>HOHO Coffee Surabaya</h1>
@endif
<p>{{ $description }}</p>
@if ($shown?->features)
<p>Di gerai {{ $shown->name }} ada {{ berderet(collect($shown->features)->map(fn ($f) => $f === 'wifi' ? 'Wi-Fi' : lcfirst(App\Models\Store::FEATURES[$f] ?? $f))) }}.</p>
@endif
<h2>Gerai</h2>
@include('toko.daftar-gerai')
@endsection
