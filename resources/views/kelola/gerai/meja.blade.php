@extends('rangka.kelola')
@section('judul', 'Meja dan kode QR')
@section('isi')
<x-kelola.judul judul="Meja dan kode QR" ket="Pembeli memindai kode di mejanya, memesan, lalu minuman diantar ke sana."><x-kelola.pilih-gerai tunggal />@if ($tables->where('is_active', true)->isNotEmpty())<a class="tombol tombol-utama tombol-kecil" href="{{ route('kelola.meja.cetak', $store) }}"><x-ikon nama="cetak" ukuran="18" />Cetak stiker</a>@endif</x-kelola.judul>
<x-galat :kecuali="['dari', 'sampai']" />
<div class="kisi dua">
  <div>
    @if ($tables->isEmpty())<p class="kosong-panel">{{ $store->name }} belum punya meja.</p>@endif
    <ul class="kartu-meja">
      @foreach ($tables as $satu)
        <li @class(['bidang', 'nonaktif' => ! $satu->is_active])><strong>Meja {{ $satu->name }}</strong><kode-qr nilai="{{ $satu->url() }}" nama="Kode QR meja {{ $satu->name }}"></kode-qr>
          <details class="yakin" @if (old('_baris') === (string) $satu->id) open @endif><summary class="tombol tombol-teks tombol-kecil">Atur</summary><div>
            <form class="formulir" method="post" action="{{ route('kelola.meja.perbarui', $satu) }}">@csrf @method('put')<input type="hidden" name="_baris" value="{{ $satu->id }}"><x-kelola.isian nama="nama" label="Nama" :nilai="$satu->name" :baris="$satu->id" maxlength="20" required /><x-kelola.centang nama="aktif" label="Dipakai" :nilai="$satu->is_active" :baris="$satu->id" /><button class="tombol tombol-gelap tombol-kecil">Simpan</button></form>
            <form method="post" action="{{ route('kelola.meja.perbarui', $satu) }}">@csrf @method('put')<input type="hidden" name="kode_baru" value="1"><button class="tombol tombol-teks tombol-kecil">Ganti kode QR</button></form>
            <form method="post" action="{{ route('kelola.meja.hapus', $satu) }}">@csrf @method('delete')<button class="tombol tombol-teks tombol-kecil">Hapus meja</button></form></div></details></li>
      @endforeach
    </ul>
  </div>
  <form class="bidang formulir" method="post" action="{{ route('kelola.meja.simpan', $store) }}">@csrf<h2>Tambah meja</h2><div class="sebaris"><x-kelola.isian nama="dari" label="Nomor pertama" jenis="number" min="1" max="200" :nilai="(int) $tables->max('sort') + 1" required /><x-kelola.isian nama="sampai" label="Nomor terakhir" jenis="number" min="1" max="200" :nilai="(int) $tables->max('sort') + 1" required /></div><div><button class="tombol tombol-gelap">Tambahkan</button></div></form>
</div>
@endsection
