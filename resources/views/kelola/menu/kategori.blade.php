@extends('rangka.kelola')
@section('judul', 'Kategori')
@section('isi')
<x-kelola.judul judul="Kategori" ket="Kelompok menu di website, menurut urutannya." />
<x-galat :kecuali="['nama', 'urutan']" />
<div class="kisi dua">
  <ul class="bidang daftar">
    @foreach ($categories as $satu)
      <li><details @if (old('_baris') === (string) $satu->id) open @endif><summary><span><strong>{{ $satu->name }}</strong><small>{{ $satu->products_count }} menu</small></span><x-ikon nama="kanan" ukuran="20" /></summary>
        <form class="formulir" method="post" action="{{ route('kelola.kategori.perbarui', $satu) }}">@csrf @method('put')<input type="hidden" name="_baris" value="{{ $satu->id }}">
          <div class="sebaris"><x-kelola.isian nama="nama" label="Nama" :nilai="$satu->name" :baris="$satu->id" maxlength="40" required /><x-kelola.isian nama="urutan" label="Urutan" jenis="number" :nilai="$satu->sort" :baris="$satu->id" min="0" max="999" /></div>
          <div class="berjajar"><button class="tombol tombol-gelap tombol-kecil">Simpan</button>@unless ($satu->products_count)<button class="tombol tombol-teks tombol-kecil" form="hapus-{{ $satu->id }}">Hapus</button>@endunless</div></form>
        @unless ($satu->products_count)<form id="hapus-{{ $satu->id }}" method="post" action="{{ route('kelola.kategori.hapus', $satu) }}">@csrf @method('delete')</form>@endunless</details></li>
    @endforeach
  </ul>
  <form class="bidang formulir" method="post" action="{{ route('kelola.kategori.simpan') }}">@csrf<input type="hidden" name="_baris" value="baru"><h2>Kategori baru</h2><x-kelola.isian nama="nama" label="Nama" baris="baru" maxlength="40" required /><div><button class="tombol tombol-utama">Tambahkan</button></div></form>
</div>
@endsection
