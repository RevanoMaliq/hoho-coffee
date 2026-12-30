@extends('rangka.kelola')
@section('judul', 'Pengguna')
@section('isi')
<x-kelola.judul judul="Pengguna"><a class="tombol tombol-utama tombol-kecil" href="{{ route('kelola.pengguna.tambah') }}"><x-ikon nama="tambah" ukuran="18" />Pengguna baru</a></x-kelola.judul>
@if ($baru = session('sandi'))
  <div class="sandi-sekali" role="status"><h2>Kata sandi untuk {{ $baru['nama'] }}</h2><code>{{ $baru['sandi'] }}</code><p>Masuk dengan {{ $baru['email'] }}. Catat sekarang, karena hanya tampil sekali. Saat pertama masuk, kata sandinya wajib diganti.</p><button type="button" class="tombol tombol-gelap tombol-kecil" style="margin-top: 12px" data-salin="{{ $baru['sandi'] }}"><x-ikon nama="salin" ukuran="18" />Salin</button></div>
@endif
<ul class="bidang daftar">
  @foreach ($users as $satu)
    <li @class(['nonaktif' => ! $satu->is_active])><div><h2><a href="{{ route('kelola.pengguna.ubah', $satu) }}">{{ $satu->name }}</a></h2><p>{{ $satu->email }}</p><p>{{ $satu->last_login_at ? 'Terakhir masuk '.tanggal($satu->last_login_at, 'D MMMM').' pukul '.jam($satu->last_login_at) : 'Belum pernah masuk' }}</p></div>
      <div class="aksi-baris"><span class="cap {{ $satu->is_active ? 'cap-menunggu_bayar' : 'cap-mati' }}">{{ $satu->is_active ? $satu->role->label().($satu->store ? ' '.$satu->store->name : '') : 'Nonaktif' }}</span></div></li>
  @endforeach
</ul>
@endsection
