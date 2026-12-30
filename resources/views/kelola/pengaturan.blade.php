@extends('rangka.kelola')
@section('judul', 'Aturan')
@section('isi')
@php $isi = fn (string $kunci) => $settings[$kunci]; @endphp
<x-kelola.judul judul="Aturan" ket="Berlaku di semua gerai begitu disimpan. Angka awalnya usulan, bukan aturan resmi." />
<x-galat />
<form class="tumpuk" method="post" action="{{ route('kelola.pengaturan.simpan') }}" data-aturan>
  @csrf @method('put')
  <div class="kolom">
    <section class="bidang formulir"><h2>Kartu setia</h2><div class="sebaris"><x-kelola.isian nama="card_windows" :label="$labels['card_windows']" jenis="number" :nilai="$isi('card_windows')" min="4" max="12" required /><x-kelola.isian nama="reward_max" :label="$labels['reward_max']" jenis="rupiah" :nilai="$isi('reward_max')" required /></div><p class="catatan-kecil"><x-ikon nama="lampu" ukuran="20" /><span data-hitung="kartu"></span></p></section>
    <section class="bidang formulir"><h2>Antar</h2>
      <div class="sebaris"><x-kelola.isian nama="delivery_radius" :label="$labels['delivery_radius']" jenis="number" belakang="km" :nilai="$isi('delivery_radius')" min="1" max="30" required /><x-kelola.isian nama="delivery_min" :label="$labels['delivery_min']" jenis="rupiah" :nilai="$isi('delivery_min')" required />
        <x-kelola.isian nama="delivery_base" :label="$labels['delivery_base']" jenis="rupiah" :nilai="$isi('delivery_base')" required /><x-kelola.isian nama="delivery_base_km" :label="$labels['delivery_base_km']" jenis="number" belakang="km" :nilai="$isi('delivery_base_km')" min="0" max="30" required />
        <x-kelola.isian nama="delivery_per_km" :label="$labels['delivery_per_km']" jenis="rupiah" :nilai="$isi('delivery_per_km')" required /><x-kelola.isian nama="delivery_minutes_per_km" :label="$labels['delivery_minutes_per_km']" jenis="number" belakang="menit" :nilai="$isi('delivery_minutes_per_km')" min="1" max="20" required /></div>
      <dl class="rinci contoh-hitung"><div><dt>Jarak 2 km</dt><dd data-hitung="ongkir-2"></dd></div><div><dt>Jarak 4 km</dt><dd data-hitung="ongkir-4"></dd></div><div><dt>Jarak 6 km</dt><dd data-hitung="ongkir-6"></dd></div></dl></section>
    <section class="bidang formulir"><h2>Waktu tunggu</h2>
      <div class="sebaris"><x-kelola.isian nama="prep_minutes" :label="$labels['prep_minutes']" jenis="number" belakang="menit" :nilai="$isi('prep_minutes')" min="0" max="60" required /><x-kelola.isian nama="drink_seconds" :label="$labels['drink_seconds']" jenis="number" belakang="detik" :nilai="$isi('drink_seconds')" min="10" max="900" required /></div>
      <x-kelola.isian nama="food_minutes" :label="$labels['food_minutes']" jenis="number" belakang="menit" :nilai="$isi('food_minutes')" min="0" max="90" required />
      <dl class="rinci contoh-hitung"><div><dt>1 minuman, antrean kosong</dt><dd data-hitung="tunggu-1"></dd></div><div><dt>1 minuman, ada 5 di depan</dt><dd data-hitung="tunggu-6"></dd></div><div><dt>2 minuman dan makanan</dt><dd data-hitung="tunggu-makanan"></dd></div></dl></section>
    <section class="bidang formulir"><h2>Memesan dan membayar</h2>
      <div class="sebaris"><x-kelola.pilihan nama="slot_minutes" :label="$labels['slot_minutes']" :pilihan="collect([10, 15, 20, 30, 60])->mapWithKeys(fn ($m) => [$m => $m.' menit'])" :nilai="$isi('slot_minutes')" /><x-kelola.isian nama="days_ahead" :label="$labels['days_ahead']" jenis="number" belakang="hari" :nilai="$isi('days_ahead')" min="0" max="7" required />
        <x-kelola.isian nama="unpaid_minutes" :label="$labels['unpaid_minutes']" jenis="number" belakang="menit" :nilai="$isi('unpaid_minutes')" min="5" max="120" required /><x-kelola.isian nama="app_commission" :label="$labels['app_commission']" jenis="number" belakang="%" :nilai="$isi('app_commission')" min="0" max="50" required petunjuk="Hanya untuk hitungan di ringkasan." /></div>
      <x-kelola.isian nama="price_note" :label="$labels['price_note']" jenis="textarea" :nilai="$isi('price_note')" maxlength="200" petunjuk="Tampil di menu selama masih ada harga yang belum dipastikan." /></section>
  </div>
  <div><button class="tombol tombol-utama">Simpan aturan</button></div>
</form>
<section class="bidang kecil-saja" style="margin-top: 16px"><h2>Data contoh</h2>
  <p>{{ $demo['orders'] ? 'Sekarang ada '.angka($demo['orders']).' pesanan dan '.angka($demo['members']).' pelanggan contoh. Hapus semuanya sebelum panel dipakai sungguhan.' : 'Tidak ada pesanan contoh.' }}</p>
  <div class="berjajar">
    @if (config('hoho.prototype'))<form method="post" action="{{ route('kelola.contoh.buat') }}">@csrf<button class="tombol tombol-tipis">Buat ulang pesanan contoh</button></form>@endif
    @if ($demo['orders'])<details class="yakin"><summary class="tombol tombol-teks">Hapus data contoh</summary><form method="post" action="{{ route('kelola.contoh.hapus') }}">@csrf @method('delete')<p>{{ angka($demo['orders']) }} pesanan contoh dihapus dan tidak bisa dikembalikan.</p><button class="tombol tombol-utama">Hapus sekarang</button></form></details>@endif
  </div></section>
@endsection
