@extends('rangka.kelola')
@section('judul', $store->exists ? $store->name : 'Gerai baru')
@section('isi')
@php $fasilitas = collect(session()->hasOldInput() ? old('fasilitas', []) : ($store->features ?? [])); @endphp
<x-kelola.judul :judul="$store->exists ? 'Gerai '.$store->name : 'Gerai baru'" :balik="route('kelola.gerai.index')" ke="Semua gerai" />
<x-galat />
<form class="tumpuk kecil-saja" method="post" action="{{ $store->exists ? route('kelola.gerai.perbarui', $store) : route('kelola.gerai.simpan') }}">
  @csrf @if ($store->exists) @method('put') @endif
  <section class="bidang formulir">
    <div class="sebaris"><x-kelola.isian nama="nama" label="Nama gerai" :nilai="$store->name" maxlength="40" required /><x-kelola.isian nama="huruf" label="Awalan nomor antrean" :nilai="$store->letter" maxlength="2" required petunjuk="Huruf T membuat nomor T-042." /></div>
    <x-kelola.isian nama="alamat" label="Alamat" jenis="textarea" :nilai="$store->address" maxlength="200" required />
    <div class="sebaris"><x-kelola.isian nama="daerah" label="Daerah" :nilai="$store->area" maxlength="60" /><x-kelola.isian nama="patokan" label="Patokan" :nilai="$store->landmark" maxlength="120" /></div>
    <x-kelola.isian nama="whatsapp" label="WhatsApp gerai" jenis="tel" :nilai="$store->phone ? App\Support\Phone::display($store->phone) : null" maxlength="30" />
  </section>
  <section class="bidang formulir">
    <h2>Jam buka</h2>
    <p>Tutup lewat tengah malam ditulis apa adanya, misalnya 10.00 sampai 00.00.</p>
    <div class="jam-gerai">
      @foreach (App\Models\Store::WEEKDAYS as $hari => $nama)
        @php $jam = $store->hours->firstWhere('weekday', $hari); $libur = session()->hasOldInput() ? (bool) old("jam.{$hari}.libur") : (bool) $jam?->is_closed; @endphp
        <div @if ($libur) data-libur @endif><strong>{{ $nama }}</strong>
          <input type="time" name="jam[{{ $hari }}][buka]" value="{{ old("jam.{$hari}.buka", mb_substr($jam?->opens_at ?? '10:00', 0, 5)) }}" aria-label="{{ $nama }} buka pukul">
          <input type="time" name="jam[{{ $hari }}][tutup]" value="{{ old("jam.{$hari}.tutup", mb_substr($jam?->closes_at ?? '22:00', 0, 5)) }}" aria-label="{{ $nama }} tutup pukul">
          <label class="centang"><input type="checkbox" name="jam[{{ $hari }}][libur]" value="1" data-libur @checked($libur)><span>Libur</span></label>
          <x-salah :untuk="'jam.'.$hari" /></div>
      @endforeach
    </div>
    <div><button type="button" class="tombol tombol-tipis tombol-kecil" data-samakan>Samakan semua hari dengan Senin</button></div>
  </section>
  <section class="bidang formulir">
    <h2>Pelayanan</h2>
    <div><x-kelola.centang nama="antar" label="Bisa diantar" petunjuk="Ongkir dan jaraknya diatur di halaman Aturan." :nilai="$store->has_delivery" /><x-kelola.centang nama="meja" label="Bisa minum di sini" petunjuk="Pembeli memindai kode QR di meja." :nilai="$store->has_tables" /></div>
    <x-kelola.isian nama="barista" label="Barista yang meracik bersamaan" jenis="number" :nilai="$store->bar_count" min="1" max="10" required petunjuk="Menentukan perkiraan waktu tunggu di website." />
    <fieldset><legend>Fasilitas</legend><div class="keping">@foreach (App\Models\Store::FEATURES as $kode => $tulisan)<label><input type="checkbox" name="fasilitas[]" value="{{ $kode }}" @checked($fasilitas->contains($kode))><span>{{ $tulisan }}</span></label>@endforeach</div></fieldset>
  </section>
  <section class="bidang formulir">
    <h2>Peta dan tautan</h2>
    <div class="sebaris"><x-kelola.isian nama="lintang" label="Garis lintang" :nilai="$store->latitude" inputmode="decimal" data-titik petunjuk="Tempel titik dari Google Maps di sini, keduanya terisi." /><x-kelola.isian nama="bujur" label="Garis bujur" :nilai="$store->longitude" inputmode="decimal" data-titik /></div>
    <x-kelola.isian nama="peta" label="Tautan Google Maps" jenis="url" :nilai="$store->maps_url" maxlength="255" placeholder="https://" />
    <div class="sebaris"><x-kelola.isian nama="grabfood" label="Tautan GrabFood" jenis="url" :nilai="$store->grabfood_url" maxlength="255" placeholder="https://" /><x-kelola.isian nama="gofood" label="Tautan GoFood" jenis="url" :nilai="$store->gofood_url" maxlength="255" placeholder="https://" /></div>
  </section>
  <section class="bidang formulir">
    <x-kelola.isian nama="catatan" label="Catatan data" :nilai="$store->data_note" maxlength="200" petunjuk="Tampil di halaman gerai selama ada data yang belum pasti. Kosongkan kalau semuanya sudah benar." />
    <x-kelola.centang nama="aktif" label="Tampil di website dan menerima pesanan" :nilai="$store->is_active" />
  </section>
  <div class="berjajar"><button class="tombol tombol-utama">Simpan</button><a class="tombol tombol-teks" href="{{ route('kelola.gerai.index') }}">Batal</a></div>
</form>
@endsection
