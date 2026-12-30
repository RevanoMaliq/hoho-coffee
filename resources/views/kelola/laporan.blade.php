@extends('rangka.kelola')
@section('judul', 'Laporan')
@section('isi')
@php
    $selisih = fn (string $kunci) => $before[$kunci] ? (int) round(($totals[$kunci] - $before[$kunci]) / $before[$kunci] * 100) : null;
    $angka = [['Penjualan', rupiah($totals['sales']), 'sales'], ['Pesanan', angka($totals['orders']), 'orders'], ['Rata-rata belanja', rupiah($totals['average']), 'average'], ['Minuman terjual', angka($totals['drinks']), 'drinks']];
    $terpilih = collect($presets)->search(fn ($pilihan) => $pilihan->equals($period));
    $bagian = fn (array $isi) => collect($isi)->map(fn ($jumlah, $nama) => ['nama' => $nama, 'nilai' => $jumlah, 'teks' => round($jumlah / max(1, array_sum($isi)) * 100).'%'])->values();
@endphp
<x-kelola.judul judul="Laporan" :ket="ucfirst($period->text()).($panel->store() ? ', '.$panel->store()->name : ', semua gerai')"><a class="tombol tombol-kecil" href="{{ route('kelola.laporan.unduh', $period->query()) }}"><x-ikon nama="unduh" ukuran="18" />Unduh Excel</a></x-kelola.judul>
<x-galat />
<form class="saringan" method="get">
  <div class="keping">@foreach ($presets as $nama => $pilihan)<a href="{{ route('kelola.laporan', $pilihan->query()) }}" @if ($nama === $terpilih) aria-current="page" @endif>{{ $nama }}</a>@endforeach</div>
  <div class="baris-saring"><div class="rentang"><input type="date" name="dari" value="{{ $period->from->toDateString() }}" max="{{ now()->toDateString() }}" aria-label="Dari tanggal" data-kirim><span>sampai</span><input type="date" name="sampai" value="{{ $period->to->toDateString() }}" max="{{ now()->toDateString() }}" aria-label="Sampai tanggal" data-kirim></div></div>
</form>
@if (! $totals['orders'])
  <p class="kosong-panel">Belum ada penjualan {{ $period->text() }}.</p>
@else
  <ul class="angka">
    @foreach ($angka as [$nama, $nilai, $kunci])
      @php $beda = $selisih($kunci); @endphp
      <li><span>{{ $nama }}</span><strong>{{ $nilai }}</strong>@if ($beda !== null)<small class="selisih {{ $beda < 0 ? 'turun kurang' : 'lebih' }}">@if ($beda)<x-ikon nama="naik" />@endif{{ $beda ? abs($beda).'%' : 'Sama' }}</small> <small class="redup">dari {{ $period->days() === 1 ? 'hari' : $period->days().' hari' }} sebelumnya</small>@endif</li>
    @endforeach
    <li><span>Dari dibayar sampai siap</span><strong>{{ $minutes === null ? 'Belum ada' : $minutes.' menit' }}</strong><small class="redup">Nilai tengah semua pesanan</small></li>
  </ul>
  <div class="kisi dua">
    <div class="tumpuk">
      <section class="bidang"><h2>Penjualan per {{ $chart['unit'] }}</h2><x-kelola.grafik :data="$chart" :nama="'Penjualan per '.$chart['unit']" /></section>
      <section class="bidang"><h2>Jam ramai</h2><x-kelola.jam-ramai :data="$week" /></section>
      @if ($pairs->isNotEmpty())
        <section class="bidang"><h2>Sering dibeli bersama</h2><x-kelola.peringkat :baris="$pairs->map(fn ($p) => ['nama' => implode(' + ', $p['names']), 'nilai' => $p['count'], 'teks' => angka($p['count']).' pesanan'])" /></section>
      @endif
      @if ($options->isNotEmpty())<section class="bidang"><h2>Racikan yang diminta</h2><p>Persen dari gelas yang punya pilihan itu.</p><x-kelola.peringkat :baris="$options->map(fn ($o) => ['nama' => $o['name'], 'nilai' => $o['percent'], 'teks' => round($o['percent']).'%'])" /></section>@endif
    </div>
    <div class="tumpuk">
      <section class="bidang"><h2>Paling laku</h2><x-kelola.peringkat :baris="$products->map(fn ($p) => ['nama' => $p->name, 'nilai' => $p->quantity, 'teks' => angka($p->quantity), 'art' => $p->art, 'jenis' => $p->kind])" /></section>
      @if ($stores->count() > 1)<section class="bidang"><h2>Tiap gerai</h2><x-kelola.peringkat :baris="$stores->map(fn ($g) => ['nama' => $g->name, 'nilai' => $g->sales, 'teks' => rupiah($g->sales)])" /></section>@endif
      <section class="bidang"><h2>Cara menerima</h2><x-kelola.peringkat :baris="$bagian($methods)" /></section>
      <section class="bidang"><h2>Asal pesanan</h2><x-kelola.peringkat :baris="$bagian($channels)" /></section>
      <section class="bidang"><h2>Lain-lain</h2>
        <dl class="rinci"><div><dt>Pembeli berkartu</dt><dd>{{ angka($customers['people']) }}, {{ $customers['share'] }}% pernah datang</dd></div><div><dt>Potongan voucher dan kartu</dt><dd>{{ rupiah($totals['discounts']) }}</dd></div><div><dt>Ongkir yang diterima</dt><dd>{{ rupiah($totals['delivery']) }}</dd></div><div><dt>Dibatalkan</dt><dd>{{ angka($totals['cancelled']) }} pesanan</dd></div>
          @if ($commission['amount'])<div><dt>Komisi {{ $commission['percent'] }}% yang tidak terpotong</dt><dd>{{ rupiah($commission['amount']) }}</dd></div>@endif</dl></section>
    </div>
  </div>
@endif
@endsection
