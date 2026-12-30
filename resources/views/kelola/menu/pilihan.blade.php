@extends('rangka.kelola')
@section('judul', 'Pilihan racikan')
@section('isi')
<x-kelola.judul judul="Pilihan racikan" ket="Suhu, gula, es, dan tambahan yang dipilih pembeli. Harga tambahannya ikut dihitung sendiri." />
<x-galat />
<div class="tumpuk">
  @foreach ([...$groups, null] as $kelompok)
    @php
        $baris = $kelompok?->id ?? 'baru';
        $milik = (string) old('_baris') === (string) $baris;
        $isi = $milik ? collect(old('isi', [])) : ($kelompok?->options->mapWithKeys(fn ($o) => [$o->id => ['nama' => $o->name, 'harga' => $o->price ?: '', 'pengaruh' => $o->effect, 'aktif' => $o->is_active]]) ?? collect(['baru1' => ['aktif' => true], 'baru2' => ['aktif' => true]]));
        $bawaan = (string) ($milik ? old('bawaan') : $kelompok?->options->firstWhere('is_default', true)?->id);
    @endphp
    <section class="bidang">
      <div class="daftar"><details @if ($milik) open @endif style="grid-column: auto"><summary><span><strong>{{ $kelompok?->name ?? 'Tambah kelompok pilihan' }}</strong><small>{{ $kelompok ? $kelompok->options->where('is_active', true)->pluck('name')->implode(', ').'. Dipakai '.$kelompok->products_count.' menu.' : 'Misalnya ukuran, jenis susu, atau tingkat pedas.' }}</small></span><x-ikon nama="kanan" ukuran="20" /></summary>
        <form class="formulir" method="post" action="{{ $kelompok ? route('kelola.pilihan.perbarui', $kelompok) : route('kelola.pilihan.simpan') }}">
          @csrf @if ($kelompok) @method('put') @endif <input type="hidden" name="_baris" value="{{ $baris }}">
          <div class="sebaris"><x-kelola.isian nama="nama" label="Nama kelompok" :nilai="$kelompok?->name" :baris="$baris" maxlength="40" required /><x-kelola.isian nama="petunjuk" label="Petunjuk untuk pembeli" :nilai="$kelompok?->hint" :baris="$baris" maxlength="80" /></div>
          <x-kelola.centang nama="banyak" label="Boleh memilih lebih dari satu" petunjuk="Untuk tambahan seperti espresso atau es krim." :nilai="$kelompok?->is_multiple" :baris="$baris" />
          <div id="isi-{{ $baris }}">
            @foreach ($isi as $kunci => $satu)<x-kelola.baris-pilihan :kunci="$kunci" :satu="$satu" :bawaan="$bawaan === (string) $kunci" />@endforeach
            <template><x-kelola.baris-pilihan kunci="BARU" :satu="['aktif' => true]" /></template>
          </div>
          <div class="berjajar"><button type="button" class="tombol tombol-tipis tombol-kecil" data-tambah-baris="isi-{{ $baris }}"><x-ikon nama="tambah" ukuran="18" />Tambah pilihan</button><button class="tombol tombol-gelap tombol-kecil">Simpan</button></div>
          <p class="keterangan">Kosongkan nama untuk menghapus satu pilihan. Pilihan bawaan dipakai saat pembeli tidak mengubah apa pun.</p>
        </form>
        @if ($kelompok)<details class="yakin"><summary class="tombol tombol-teks tombol-kecil" style="display: inline-flex">Hapus kelompok ini</summary><form method="post" action="{{ route('kelola.pilihan.hapus', $kelompok) }}">@csrf @method('delete')<p>Pilihan ini hilang dari {{ $kelompok->products_count }} menu.</p><button class="tombol tombol-utama tombol-kecil">Hapus {{ $kelompok->name }}</button></form></details>@endif
      </details></div>
    </section>
  @endforeach
</div>
@endsection
