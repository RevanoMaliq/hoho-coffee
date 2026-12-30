@extends('rangka.kelola')
@section('judul', 'Profil dan kata sandi')
@section('isi')
<x-kelola.judul judul="Profil dan kata sandi" :ket="$user->email.', '.mb_strtolower($user->role->label())" />
<x-galat />
<form class="bidang formulir kecil-saja" method="post" action="{{ route('kelola.profil.simpan') }}">
  @csrf @method('put')
  <x-kelola.isian nama="nama" label="Nama" :nilai="$user->name" maxlength="60" required autocomplete="name" />
  <h2>Ganti kata sandi</h2>
  <x-kelola.isian nama="sandi_lama" label="Kata sandi sekarang" jenis="password" autocomplete="current-password" />
  <div class="sebaris"><x-kelola.isian nama="sandi_baru" label="Kata sandi baru" jenis="password" autocomplete="new-password" petunjuk="Paling sedikit 8 karakter, berisi huruf dan angka." /><x-kelola.isian nama="sandi_baru_confirmation" label="Ulangi kata sandi baru" jenis="password" autocomplete="new-password" /></div>
  <div><button class="tombol tombol-utama">Simpan</button></div>
</form>
@endsection
