@extends('rangka.kelola')
@section('judul', $product->exists ? $product->name : 'Menu baru')
@section('isi')
@php
    $lama = session()->hasOldInput();
    $terpilih = fn (string $kunci, $asli) => collect($lama ? old($kunci, []) : $asli)->map(fn ($v) => (string) $v);
    $label = $terpilih('label', $product->tags ?? []);
    $racikan = $terpilih('pilihan', $product->optionGroups->modelKeys());
    $macam = old('macam', $product->kind);
@endphp
<x-kelola.judul :judul="$product->exists ? $product->name : 'Menu baru'" :balik="route('kelola.menu.index')" ke="Semua menu" />
<x-galat />
<div class="kisi dua">
  <form class="tumpuk" method="post" enctype="multipart/form-data" action="{{ $product->exists ? route('kelola.menu.perbarui', $product) : route('kelola.menu.simpan') }}" data-formulir-menu>
    @csrf @if ($product->exists) @method('put') @endif
    <section class="bidang formulir">
      <x-kelola.isian nama="nama" label="Nama menu" :nilai="$product->name" maxlength="60" required />
      <div class="sebaris"><x-kelola.isian nama="harga" label="Harga" jenis="rupiah" :nilai="$product->price" required /><x-kelola.pilihan nama="kategori" label="Kategori" :pilihan="$categories->pluck('name', 'id')" :nilai="$product->category_id" /></div>
      <x-kelola.isian nama="keterangan" label="Keterangan singkat" jenis="textarea" :nilai="$product->description" maxlength="200" petunjuk="Ceritakan rasanya, supaya pembeli baru berani mencoba." />
      <fieldset><legend>Jenis</legend><div class="keping">@foreach (['minuman' => 'Minuman', 'makanan' => 'Makanan'] as $kode => $tulisan)<label><input type="radio" name="macam" value="{{ $kode }}" @checked($macam === $kode)><span>{{ $tulisan }}</span></label>@endforeach</div></fieldset>
      <fieldset class="hanya-minuman"><legend>Rasa</legend>
        @foreach (App\Models\Product::TASTES as $kode => $tulisan)
          @php $nilai = (int) old("rasa.{$kode}", $product->taste[$kode] ?? 0); @endphp
          <label class="geser-rasa"><span>{{ $tulisan }}</span><input type="range" name="rasa[{{ $kode }}]" min="0" max="5" value="{{ $nilai }}"><output>{{ $nilai }}</output></label>
        @endforeach
      </fieldset>
    </section>
    <section class="bidang formulir">
      <h2>Gambar</h2>
      <div class="isian"><label for="isian-foto">Foto menu</label><input type="file" id="isian-foto" name="foto" accept="image/jpeg,image/png,image/webp"><small>Foto dari ponsel dikecilkan sendiri. Selama belum ada foto, yang tampil gambar 3D di bawah.</small><x-salah untuk="foto" /></div>
      @if ($product->photo_path)<x-kelola.centang nama="hapus_foto" label="Hapus foto yang sekarang" />@endif
      <fieldset><legend>Gambar 3D</legend><div class="pilih-gambar" data-pilih-gambar><input type="hidden" name="ilustrasi" value="{{ old('ilustrasi', $product->art) }}"></div></fieldset>
    </section>
    <section class="bidang formulir">
      <h2>Racikan dan label</h2>
      <fieldset><legend>Yang bisa dipilih pembeli</legend><div class="keping">@foreach ($groups as $kelompok)<label><input type="checkbox" name="pilihan[]" value="{{ $kelompok->id }}" @checked($racikan->contains((string) $kelompok->id))><span>{{ $kelompok->name }}</span></label>@endforeach</div></fieldset>
      <fieldset><legend>Label, dipakai untuk pencarian dan "Pilihkan untukku"</legend><div class="keping">@foreach (App\Models\Product::TAGS as $kode => $tulisan)<label><input type="checkbox" name="label[]" value="{{ $kode }}" @checked($label->contains($kode))><span>{{ $tulisan }}</span></label>@endforeach</div></fieldset>
      <x-kelola.isian nama="mengandung" label="Bahan yang perlu diketahui" :nilai="implode(', ', $product->contains ?? [])" maxlength="120" petunjuk="Pisahkan dengan koma, misalnya susu, kacang." />
      <x-kelola.isian nama="catatan" label="Catatan untuk pembeli" :nilai="$product->note" maxlength="160" />
    </section>
    <section class="bidang">
      <x-kelola.centang nama="aktif" label="Tampil di website" :nilai="$product->is_active" />
      <x-kelola.centang nama="favorit" label="Tandai sebagai favorit" petunjuk="Muncul di beranda." :nilai="$product->is_favorite" />
      <x-kelola.centang nama="harga_pasti" label="Harganya sudah dipastikan" :petunjuk="$product->exists && ! $product->hasConfirmedPrice() ? 'Sumber harga sekarang: '.App\Models\Product::PRICE_SOURCES[$product->price_source].'.' : null" :nilai="$product->hasConfirmedPrice()" />
    </section>
    <div class="berjajar"><button class="tombol tombol-utama">{{ $product->exists ? 'Simpan' : 'Tambahkan ke menu' }}</button><a class="tombol tombol-teks" href="{{ route('kelola.menu.index') }}">Batal</a></div>
  </form>
  <aside class="tumpuk menempel">
    <div class="bidang"><h2>Yang dilihat pembeli</h2><div class="contoh-kartu" data-contoh-menu data-foto="{{ $product->photoUrl() }}"></div></div>
    @if ($product->exists)
      <details class="yakin"><summary class="tombol tombol-teks">Hapus menu ini</summary><form method="post" action="{{ route('kelola.menu.hapus', $product) }}">@csrf @method('delete')<p>Pesanan dan laporan lama tidak berubah. Kalau hanya libur sebentar, cukup matikan "Tampil di website".</p><button class="tombol tombol-utama">Hapus {{ $product->name }}</button></form></details>
    @endif
  </aside>
</div>
@endsection
