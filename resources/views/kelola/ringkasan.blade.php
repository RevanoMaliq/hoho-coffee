@extends('rangka.kelola')
@section('judul', 'Ringkasan')
@section('isi')
@php
    use App\Support\Artwork;

    $gambar = 'gerai-'.Artwork::shopPhase($stores->firstWhere('store.slug', 'tunjungan')['store'] ?? $stores->first()['store']);
    $beda = $today['usual'] ? (int) round(($today['sales'] - $today['usual']) / $today['usual'] * 100) : null;
@endphp
<h1 class="tersembunyi">Ringkasan {{ $today['title'] }}</h1>
<section class="hari-ini" aria-label="Penjualan {{ $today['title'] }}">
  <picture aria-hidden="true">
    <source media="(max-width: 639.98px)" srcset="{{ Artwork::srcset($gambar.'-tegak') }}" sizes="100vw">
    <img src="{{ Artwork::url($gambar.'-lebar') }}" srcset="{{ Artwork::srcset($gambar.'-lebar') }}" sizes="(min-width: 1100px) 1220px, 100vw" alt="">
  </picture>
  <p>Penjualan {{ $today['title'] }}</p>
  <p class="besar">{{ rupiah($today['sales']) }}</p>
  <p>{{ angka($today['orders']) }} pesanan
    @if ($beda !== null)<br><span class="selisih {{ $beda < 0 ? 'turun' : '' }}">@if ($beda)<x-ikon nama="naik" />@endif{{ $beda === 0 ? 'Sama dengan' : abs($beda).'% '.($beda > 0 ? 'di atas' : 'di bawah') }}</span> {{ $today['weekday'] }} biasanya{{ $today['running'] ? ' di jam ini' : '' }} @endif</p>
</section>

<ul class="gerai-kini">
  @foreach ($stores as $satu)
    @php ['open' => $buka, 'text' => $keadaan] = $satu['store']->statusNow(); @endphp
    <li id="gerai-{{ $satu['store']->slug }}"><div>
      <h2>{{ $satu['store']->name }}<small class="{{ $buka && ! $satu['store']->isPaused() ? 'buka' : 'tutup' }}">{{ $satu['store']->isPaused() ? 'Dijeda sampai '.jam($satu['store']->paused_until) : $keadaan }}</small></h2>
      <x-kelola.lampu :menyala="min(8, $satu['queue'])" :jumlah="8" />
      <p><strong>{{ $satu['queue'] }} di antrean</strong><br>{{ $satu['queue'] ? "Tunggu {$satu['wait'][0]} sampai {$satu['wait'][1]} menit" : ($buka ? 'Pesanan baru langsung diracik' : 'Pesanan baru dijadwalkan setelah buka') }}<br>{{ $satu['running'] ? '' : 'Kemarin ' }}{{ rupiah($satu['sales']) }} dari {{ $satu['orders'] }} pesanan</p>
      <form method="post" action="{{ route('kelola.gerai-aktif') }}">@csrf<input type="hidden" name="gerai" value="{{ $satu['store']->id }}"><button class="tombol tombol-tipis tombol-kecil" name="ke" value="papan">Buka papan</button></form>
    </div></li>
  @endforeach
</ul>

@if ($insights)
  <ul class="saran" aria-label="Saran">
    @foreach ($insights as $saran)
      <li><x-ikon :nama="$saran['icon']" ukuran="26" /><div><h3>{{ $saran['title'] }}</h3><p>{{ $saran['text'] }}</p></div><a class="tautan" href="{{ $saran['url'] }}">{{ $saran['action'] }}<x-ikon nama="panah" ukuran="18" /></a></li>
    @endforeach
  </ul>
@endif

<div class="kisi dua" style="margin-top: 12px">
  <div class="tumpuk">
    <section class="bidang"><div class="kepala-bidang"><h2>Penjualan 14 hari</h2><a class="tautan" href="{{ route('kelola.laporan') }}">Laporan lengkap</a></div><x-kelola.grafik :data="$chart" nama="Penjualan 14 hari terakhir" /></section>
    <section class="bidang"><h2>Jam ramai</h2><p>Rata-rata 28 hari terakhir. Berguna untuk mengatur jadwal barista.</p><x-kelola.jam-ramai :data="$week" /></section>
  </div>
  <div class="tumpuk">
    <section class="bidang"><h2>Paling laku 28 hari ini</h2><x-kelola.peringkat :baris="$products->map(fn ($p) => ['nama' => $p->name, 'nilai' => $p->quantity, 'teks' => angka($p->quantity), 'art' => $p->art, 'jenis' => $p->kind])" /></section>
    @if ($commission['amount'])
      <section class="potongan"><h2>Tidak terpotong komisi</h2><strong>{{ rupiah($commission['amount']) }}</strong><p>Kalau pesanan website 28 hari ini ({{ rupiah($commission['sales']) }}) masuk lewat aplikasi pesan antar dengan komisi {{ $commission['percent'] }}%, inilah potongannya.</p></section>
    @endif
    <section class="bidang"><h2>Pembeli yang kembali</h2><p>{{ angka($customers['returning']) }} dari {{ angka($customers['people']) }} pembeli berkartu dalam 28 hari ini pernah datang sebelumnya.</p><a class="tautan" href="{{ route('kelola.pelanggan') }}">Lihat pelanggan<x-ikon nama="panah" ukuran="18" /></a></section>
  </div>
</div>
@endsection
