@extends('rangka.kelola')
@section('judul', $voucher->exists ? $voucher->code : 'Voucher baru')
@section('isi')
@php
    $macam = old('macam', $voucher->kind);
    $cara = collect(session()->hasOldInput() ? old('cara', []) : ($voucher->methods ?? array_column(App\Enums\OrderMethod::cases(), 'value')));
@endphp
<x-kelola.judul :judul="$voucher->exists ? $voucher->code : 'Voucher baru'" :balik="route('kelola.voucher.index')" ke="Semua voucher" />
<x-galat />
<form class="tumpuk kecil-saja" method="post" action="{{ $voucher->exists ? route('kelola.voucher.perbarui', $voucher) : route('kelola.voucher.simpan') }}">
  @csrf @if ($voucher->exists) @method('put') @endif
  <section class="bidang formulir">
    <div class="sebaris"><x-kelola.isian nama="kode" label="Kode" :nilai="$voucher->code" maxlength="20" required autocapitalize="characters" petunjuk="Huruf dan angka, tanpa spasi." /><x-kelola.isian nama="nama" label="Nama" :nilai="$voucher->name" maxlength="60" required /></div>
    <x-kelola.isian nama="keterangan" label="Keterangan untuk pembeli" :nilai="$voucher->description" maxlength="160" />
    <fieldset><legend>Potongan</legend><div class="keping">@foreach (App\Models\Voucher::KINDS as $kode => $tulisan)<label><input type="radio" name="macam" value="{{ $kode }}" @checked($macam === $kode)><span>{{ $tulisan }}</span></label>@endforeach</div></fieldset>
    <div class="sebaris"><x-kelola.isian nama="nilai" label="Besarnya" :nilai="$voucher->amount ? angka($voucher->amount) : null" inputmode="numeric" data-rupiah required petunjuk="Angka persen atau rupiah, sesuai pilihan di atas." /><div class="hanya-persen"><x-kelola.isian nama="paling_besar" label="Paling besar" jenis="rupiah" :nilai="$voucher->max_discount" petunjuk="Boleh kosong, tetapi sebaiknya diisi." /></div></div>
  </section>
  <section class="bidang formulir">
    <h2>Syarat</h2>
    <div class="sebaris"><x-kelola.isian nama="belanja" label="Belanja paling sedikit" jenis="rupiah" :nilai="$voucher->min_subtotal ?: null" /><x-kelola.isian nama="minuman" label="Jumlah minuman paling sedikit" jenis="number" :nilai="$voucher->min_drinks ?: null" min="0" max="50" /></div>
    <fieldset><legend>Berlaku untuk</legend><div class="keping">@foreach (App\Enums\OrderMethod::cases() as $satu)<label><input type="checkbox" name="cara[]" value="{{ $satu->value }}" @checked($cara->contains($satu->value))><span>{{ $satu->label() }}</span></label>@endforeach</div></fieldset>
    <div class="sebaris"><x-kelola.isian nama="dari" label="Mulai pukul" jenis="time" :nilai="$voucher->from_time" /><x-kelola.isian nama="pukul_sampai" label="Sampai pukul" jenis="time" :nilai="$voucher->to_time" /></div>
    <div class="sebaris"><x-kelola.isian nama="mulai" label="Mulai tanggal" jenis="date" :nilai="$voucher->starts_on?->toDateString()" /><x-kelola.isian nama="sampai" label="Sampai tanggal" jenis="date" :nilai="$voucher->ends_on?->toDateString()" /></div>
    <div class="sebaris"><x-kelola.isian nama="kuota" label="Jumlah voucher" jenis="number" :nilai="$voucher->quota" min="1" petunjuk="Kosongkan kalau tidak dibatasi." /><x-kelola.isian nama="per_orang" label="Jatah tiap orang" jenis="number" :nilai="$voucher->per_member" min="1" max="100" petunjuk="Dihitung per ponsel." /></div>
    <div><x-kelola.centang nama="pertama" label="Hanya untuk pesanan pertama" :nilai="$voucher->is_first_order" /><x-kelola.centang nama="bareng" label="Hanya untuk pesan bareng" :nilai="$voucher->is_group" /></div>
  </section>
  <section class="bidang"><x-kelola.centang nama="aktif" label="Voucher berjalan" :nilai="$voucher->is_active" /><x-kelola.centang nama="tampil" label="Tampil di daftar voucher" petunjuk="Matikan untuk voucher rahasia yang hanya diketahui lewat kodenya." :nilai="$voucher->is_public" /></section>
  <div class="berjajar"><button class="tombol tombol-utama">{{ $voucher->exists ? 'Simpan' : 'Buat voucher' }}</button><a class="tombol tombol-teks" href="{{ route('kelola.voucher.index') }}">Batal</a></div>
</form>
@if ($voucher->exists && $voucher->is_active)
  <details class="yakin kecil-saja" style="margin-top: 16px"><summary class="tombol tombol-teks">Hentikan voucher ini</summary><form method="post" action="{{ route('kelola.voucher.hapus', $voucher) }}">@csrf @method('delete')<p>Pembeli tidak bisa memakainya lagi. Laporannya tetap tersimpan.</p><button class="tombol tombol-utama">Hentikan {{ $voucher->code }}</button></form></details>
@endif
@endsection
