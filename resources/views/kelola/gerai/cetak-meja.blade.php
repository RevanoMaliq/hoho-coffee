@extends('rangka.kelola')
@section('judul', 'Stiker meja '.$store->name)
@section('isi')
<div class="lembar-cetak">
  <div class="alat-cetak"><a class="tombol" href="{{ route('kelola.meja.index') }}"><x-ikon nama="kiri" />Kembali</a><button type="button" class="tombol tombol-utama" data-cetak><x-ikon nama="cetak" />Cetak {{ $tables->count() }} stiker</button></div>
  <p class="redup tak-cetak">Empat stiker di satu kertas A4. Nyalakan "grafik latar" di jendela cetak supaya warnanya ikut.</p>
  <ul class="stiker-meja">
    @foreach ($tables as $satu)
      <li><header>HOHO COFFEE<span>Meja {{ $satu->name }}</span></header><div class="stiker-qr"><kode-qr nilai="{{ $satu->url() }}" nama="Kode QR meja {{ $satu->name }}"></kode-qr></div><div><h2>Pesan dari meja ini</h2><p>Pindai, pilih, bayar. Minumannya kami antar ke sini.@if (config('hoho.prototype'))<br>Contoh prototipe @endif</p></div></li>
    @endforeach
  </ul>
</div>
@endsection
