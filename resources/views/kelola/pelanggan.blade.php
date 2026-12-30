@extends('rangka.kelola')
@section('judul', 'Pelanggan')
@section('isi')
<x-kelola.judul judul="Pelanggan" ket="Pemilik kartu setia. Data ini milik gerai, tidak seperti pembeli dari aplikasi pesan antar."><a class="tombol tombol-kecil" href="{{ route('kelola.pelanggan.unduh', array_filter(['saring' => $filter, 'cari' => $search])) }}"><x-ikon nama="unduh" ukuran="18" />Unduh Excel</a></x-kelola.judul>
<form class="saringan" method="get">
  <div class="keping">@foreach ($choices as $kode => $tulisan)<a href="{{ route('kelola.pelanggan', array_filter(['saring' => $kode === 'semua' ? null : $kode, 'cari' => $search])) }}" @if ($kode === $filter) aria-current="page" @endif>{{ $tulisan }}<small>{{ angka($counts[$kode]) }}</small></a>@endforeach</div>
  <input type="hidden" name="saring" value="{{ $filter === 'semua' ? '' : $filter }}">
  <label class="cari"><span class="tersembunyi">Cari pelanggan</span><x-ikon nama="cari" /><input type="search" name="cari" value="{{ $search }}" placeholder="Nama atau WhatsApp"></label>
</form>
@if ($filter === 'lama')<p class="catatan-kecil awas" style="margin-bottom: 16px"><x-ikon nama="info" ukuran="20" /><span>Pernah memesan tiga kali atau lebih, lalu tidak datang lebih dari {{ App\Services\Insights::AWAY_DAYS }} hari. Kirimi pesan hanya kalau mereka bersedia dihubungi.</span></p>@endif
@if ($members->isEmpty())
  <p class="kosong-panel">{{ $search ? 'Tidak ada pelanggan dengan nama atau nomor itu.' : 'Belum ada pelanggan di kelompok ini.' }}</p>
@else
  <div class="bidang"><div class="gulir">
    <table class="tabel tabel-pelanggan">
      <thead><tr><th>Nama</th><th>Kartu</th><th class="n">Kunjungan</th><th class="n">Belanja</th><th class="n">Terakhir</th></tr></thead>
      <tbody>
        @foreach ($members as $satu)
          <tr><th>{{ $satu->name ?: 'Tanpa nama' }}<small>{{ App\Support\Phone::display($satu->phone) ?: 'Tanpa nomor' }}</small></th>
            <td><x-kelola.lampu :menyala="$satu->windows" :jumlah="$size" :nama="$satu->windows.' dari '.$size.' lampu menyala'" />@if ($satu->rewards)<small>{{ $satu->rewards }} minuman gratis</small>@endif</td>
            <td class="n" data-nama="Kunjungan">{{ angka($satu->visits) }}</td><td class="n" data-nama="Belanja">{{ rupiah($satu->spent) }}</td><td class="n" data-nama="Terakhir">{{ $satu->last_day ? tanggal($satu->last_day, 'D MMM') : 'Belum' }}</td></tr>
        @endforeach
      </tbody>
    </table>
  </div></div>
  {{ $members->links() }}
@endif
@endsection
