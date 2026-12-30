@extends('rangka.kelola')
@section('judul', 'Menu dan harga')
@section('isi')
<x-kelola.judul judul="Menu dan harga" ket="Ubah harga langsung di daftar ini, lalu simpan sekali untuk semuanya."><a class="tombol tombol-utama tombol-kecil" href="{{ route('kelola.menu.tambah') }}"><x-ikon nama="tambah" ukuran="18" />Menu baru</a></x-kelola.judul>
<x-galat />
<div class="saringan">
  <div class="keping"><a href="{{ route('kelola.menu.index') }}" @empty ($filters['saring']) aria-current="page" @endempty>Semua</a>@foreach ($choices as $kode => $tulisan)<a href="{{ route('kelola.menu.index', ['saring' => $kode]) }}" @if (($filters['saring'] ?? '') === $kode) aria-current="page" @endif>{{ $tulisan }}</a>@endforeach</div>
  <label class="cari"><span class="tersembunyi">Cari menu</span><x-ikon nama="cari" /><input type="search" placeholder="Cari di {{ $count }} menu" data-saring="#daftar-menu"></label>
</div>
@if (! $count)
  <p class="kosong-panel">{{ ($filters['saring'] ?? '') === 'belum-pasti' ? 'Semua harga sudah dipastikan.' : 'Tidak ada menu di saringan ini.' }}</p>
@else
  <form method="post" action="{{ route('kelola.menu.harga') }}" data-harga id="daftar-menu">
    @csrf @method('put')
    <div class="kolom">
      @foreach ($groups as [$kategori, $isi])
        <section class="bidang" data-kelompok>
          <h2>{{ $kategori->name }}</h2>
          <ul class="daftar menu-harga">
            @foreach ($isi as $satu)
              <li data-cari="{{ mb_strtolower($satu->name) }}" @class(['nonaktif' => ! $satu->is_active])>
                <x-kelola.gambar :art="$satu->art" :jenis="$satu->kind" :foto="$satu->photoUrl()" />
                <div><h3><a href="{{ route('kelola.menu.ubah', $satu) }}">{{ $satu->name }}</a></h3>
                  <p>{{ implode(', ', array_filter([$satu->is_active ? null : 'Disembunyikan', $satu->is_favorite ? 'Favorit' : null, App\Models\Product::PRICE_SOURCES_SHORT[$satu->price_source]])) }}</p></div>
                <label><span class="tersembunyi">Harga {{ $satu->name }}</span><span class="dengan-satuan"><span class="depan">Rp</span><input type="text" inputmode="numeric" autocomplete="off" name="harga[{{ $satu->id }}]" value="{{ angka($satu->price) }}" data-rupiah></span></label>
              </li>
            @endforeach
          </ul>
        </section>
      @endforeach
    </div>
    <div class="batang-simpan" hidden><span data-jumlah></span><button class="tombol tombol-utama tombol-kecil">Simpan harga</button></div>
    @if ($groups->contains(fn ($kelompok) => $kelompok[1]->contains(fn ($p) => ! $p->hasConfirmedPrice())))
      <div class="bidang" style="margin-top: 16px"><h2>Harganya sudah benar semua?</h2><p>Setelah ditandai, keterangan "harga bisa berubah" hilang dari menu di daftar ini.</p><button class="tombol tombol-tipis" name="pasti" value="1">Tandai semua harga sudah benar</button></div>
    @endif
  </form>
@endif
@endsection
