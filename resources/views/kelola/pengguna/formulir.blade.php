@extends('rangka.kelola')
@section('judul', $account->exists ? $account->name : 'Pengguna baru')
@section('isi')
@php $peran = old('peran', $account->role->value); @endphp
<x-kelola.judul :judul="$account->exists ? $account->name : 'Pengguna baru'" :balik="route('kelola.pengguna.index')" ke="Semua pengguna" />
<x-galat />
<form class="tumpuk kecil-saja" method="post" action="{{ $account->exists ? route('kelola.pengguna.perbarui', $account) : route('kelola.pengguna.simpan') }}">
  @csrf @if ($account->exists) @method('put') @endif
  <section class="bidang formulir">
    <x-kelola.isian nama="nama" label="Nama" :nilai="$account->name" maxlength="60" required /><x-kelola.isian nama="email" label="Email" jenis="email" :nilai="$account->email" maxlength="120" required autocomplete="off" />
    <fieldset class="peran"><legend>Peran</legend>@foreach ($roles as $satu)<label><input type="radio" name="peran" value="{{ $satu->value }}" @checked($peran === $satu->value)><span><strong>{{ $satu->label() }}</strong>{{ $satu->description() }}</span></label>@endforeach</fieldset>
    <div class="hanya-barista"><x-kelola.pilihan nama="gerai" label="Bekerja di gerai" :pilihan="$stores->pluck('name', 'id')" kosong="Pilih gerai" :nilai="$account->store_id" /></div>
    @if ($account->exists)<x-kelola.centang nama="aktif" label="Boleh masuk ke panel" :nilai="$account->is_active" />@else<p class="keterangan">Kata sandi sementara dibuat otomatis dan tampil sekali setelah disimpan.</p>@endif
  </section>
  <div class="berjajar"><button class="tombol tombol-utama">{{ $account->exists ? 'Simpan' : 'Buat akun' }}</button><a class="tombol tombol-teks" href="{{ route('kelola.pengguna.index') }}">Batal</a></div>
</form>
@if ($account->exists && ! $account->is($panel->user()))
  <details class="yakin kecil-saja" style="margin-top: 16px"><summary class="tombol tombol-teks">Buat kata sandi baru</summary><form method="post" action="{{ route('kelola.pengguna.sandi', $account) }}">@csrf<p>{{ $account->name }} langsung keluar dari semua perangkat dan masuk lagi dengan kata sandi yang baru.</p><button class="tombol tombol-gelap">Buat kata sandi baru</button></form></details>
@endif
@endsection
