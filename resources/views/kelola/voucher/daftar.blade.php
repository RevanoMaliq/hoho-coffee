@extends('rangka.kelola')
@section('judul', 'Voucher')
@section('isi')
<x-kelola.judul judul="Voucher" ket="Voucher di sini milik gerai sendiri, jadi seluruh potongannya kamu yang menentukan."><a class="tombol tombol-utama tombol-kecil" href="{{ route('kelola.voucher.tambah') }}"><x-ikon nama="tambah" ukuran="18" />Voucher baru</a></x-kelola.judul>
@if (config('hoho.prototype'))<p class="catatan-kecil awas" style="margin-bottom: 16px"><x-ikon nama="info" ukuran="20" /><span>Semua voucher di sini contoh, bukan promo resmi HOHO Coffee.</span></p>@endif
<ul class="bidang daftar baris-voucher">
  @forelse ($vouchers as $satu)
    <li @class(['nonaktif' => ! $satu->is_active])>
      <div><h2><a href="{{ route('kelola.voucher.ubah', $satu) }}">{{ $satu->code }}</a></h2><p>{{ $satu->name }}. {{ $satu->summary() }}</p></div>
      <dl class="angka-kecil"><div><dt>Dipakai</dt><dd>{{ angka($satu->used) }}{{ $satu->quota ? ' dari '.angka($satu->quota) : '' }} kali</dd></div><div><dt>Potongan</dt><dd>{{ rupiah($satu->given) }}</dd></div><div><dt>Penjualan</dt><dd>{{ rupiah($satu->sales) }}</dd></div></dl>
      <span class="cap cap-{{ $satu->is_active ? 'aktif' : 'mati' }}">{{ $satu->is_active ? 'Berjalan' : 'Berhenti' }}</span>
    </li>
  @empty
    <li>Belum ada voucher.</li>
  @endforelse
</ul>
@endsection
