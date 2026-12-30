@extends('rangka.kelola')
@section('judul', 'Pesanan')
@section('isi')
@php $tetap = array_filter(Arr::only($filters, ['tanggal', 'cara', 'cari'])); @endphp
<x-kelola.judul judul="Pesanan"><a class="tombol tombol-gelap tombol-kecil" href="{{ route('kelola.kasir') }}"><x-ikon nama="tambah" ukuran="18" />Pesanan di kasir</a></x-kelola.judul>
<x-galat />
<form class="saringan" method="get">
  <div class="keping">
    @foreach ($tabs as $kode => $tulisan)
      @continue ($kode === 'kembali' && ! $counts['kembali'] && $tab !== 'kembali')
      <a href="{{ route('kelola.pesanan.index', ['tampil' => $kode, ...$tetap]) }}" @if ($kode === $tab) aria-current="page" @endif>{{ $tulisan }}@isset ($counts[$kode])<small>{{ $counts[$kode] }}</small>@endisset</a>
    @endforeach
  </div>
  <input type="hidden" name="tampil" value="{{ $tab }}">
  <div class="baris-saring">
    <label class="cari"><span class="tersembunyi">Cari pesanan</span><x-ikon nama="cari" /><input type="search" name="cari" value="{{ $filters['cari'] ?? '' }}" placeholder="Nomor, nama, atau WhatsApp"></label>
    <label><span class="tersembunyi">Tanggal</span><input type="date" name="tanggal" value="{{ $filters['tanggal'] ?? '' }}" max="{{ now()->toDateString() }}" data-kirim></label>
    <label><span class="tersembunyi">Cara menerima</span><select name="cara" data-kirim><option value="">Semua cara</option>@foreach (App\Enums\OrderMethod::cases() as $cara)<option value="{{ $cara->value }}" @selected(($filters['cara'] ?? '') === $cara->value)>{{ $cara->label() }}</option>@endforeach</select></label>
  </div>
</form>

@if ($orders->isEmpty())
  <p class="kosong-panel">{{ $tetap ? 'Tidak ada pesanan yang cocok dengan saringan ini.' : ($tab === 'berjalan' ? 'Tidak ada pesanan yang sedang berjalan.' : 'Belum ada pesanan di sini.') }}</p>
@else
  <ul class="bidang daftar baris-pesanan">
    @foreach ($orders as $satu)
      <li>
        <p class="nomor"><a href="{{ route('kelola.pesanan.lihat', $satu) }}">{{ $satu->label() }}</a><small>{{ $satu->created_at->isToday() ? jam($satu->created_at) : tanggal($satu->created_at, 'D MMM') }}</small></p>
        <div>
          <h2><a href="{{ route('kelola.pesanan.lihat', $satu) }}">{{ $satu->customer_name }}</a></h2>
          <p>{{ $satu->items->map(fn ($i) => ($i->quantity > 1 ? "{$i->quantity}x " : '').$i->name)->implode(', ') }}</p>
          <p>{{ $satu->method === App\Enums\OrderMethod::Meja ? 'Meja '.($satu->table_name ?? '?') : $satu->method->label() }}{{ $panel->storeId() ? '' : ', '.$satu->store->name }}{{ $satu->scheduled_at ? ', untuk '.jam($satu->scheduled_at) : '' }}{{ $satu->is_group ? ', bareng' : '' }}</p>
        </div>
        <div class="kanan">
          <strong>{{ rupiah($satu->total) }}</strong><x-kelola.cap :status="$satu->status" />
          @if ($satu->payment_status === App\Enums\PaymentStatus::PerluDikembalikan)<x-kelola.cap :status="$satu->payment_status" />@endif
        </div>
      </li>
    @endforeach
  </ul>
  {{ $orders->links() }}
@endif
@endsection
