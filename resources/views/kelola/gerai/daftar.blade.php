@extends('rangka.kelola')
@section('judul', 'Gerai dan jam buka')
@section('isi')
<x-kelola.judul judul="Gerai dan jam buka"><a class="tombol tombol-utama tombol-kecil" href="{{ route('kelola.gerai.tambah') }}"><x-ikon nama="tambah" ukuran="18" />Gerai baru</a></x-kelola.judul>
<x-galat :kecuali="['mulai', 'sampai', 'alasan', 'gerai']" />
<div class="kisi dua">
  <ul class="bidang daftar daftar-gerai">
    @foreach ($stores as $satu)
      @php ['open' => $buka, 'text' => $keadaan] = $satu->statusNow(); @endphp
      <li @class(['nonaktif' => ! $satu->is_active])>
        <div><h2><a href="{{ route('kelola.gerai.ubah', $satu) }}">{{ $satu->name }}</a></h2><p>{{ $satu->address }}</p>
          <p>{{ $satu->is_active ? $keadaan : 'Disembunyikan dari website' }}. {{ collect($satu->weeklyHours())->map(fn ($j) => "{$j['days']} {$j['text']}")->implode(', ') }}</p>
          <p>{{ implode(', ', array_filter([$satu->has_delivery ? 'Bisa diantar' : 'Tidak diantar', $satu->has_tables ? "{$satu->tables_count} meja" : 'Tanpa meja', "{$satu->bar_count} barista meracik"])) }}</p>
          @if ($satu->data_note)<p class="catatan-kecil awas" style="margin-top: 8px; color: inherit"><x-ikon nama="info" ukuran="20" /><span>{{ $satu->data_note }}</span></p>@endif</div>
      </li>
    @endforeach
  </ul>
  <div class="tumpuk">
    <section class="bidang"><h2>Hari libur</h2><p>Website tidak menerima pesanan di tanggal ini.</p>
      <ul class="daftar">
        @forelse ($closures as $satu)
          <li><div><h3>{{ tanggal($satu->date, 'dddd, D MMMM') }}</h3><p>{{ $satu->store?->name ?? 'Semua gerai' }}{{ $satu->reason ? ", {$satu->reason}" : '' }}</p></div><form method="post" action="{{ route('kelola.libur.hapus', $satu) }}">@csrf @method('delete')<button class="bulat" aria-label="Hapus libur {{ tanggal($satu->date, 'D MMMM') }}"><x-ikon nama="hapus" ukuran="20" /></button></form></li>
        @empty
          <li class="redup">Belum ada hari libur yang dicatat.</li>
        @endforelse
      </ul>
    </section>
    <form class="bidang formulir" method="post" action="{{ route('kelola.libur.simpan') }}">@csrf<h2>Tambah hari libur</h2>
      <x-kelola.pilihan nama="gerai" label="Gerai" :pilihan="$stores->where('is_active', true)->pluck('name', 'id')" kosong="Semua gerai" />
      <div class="sebaris"><x-kelola.isian nama="mulai" label="Mulai" jenis="date" min="{{ now()->toDateString() }}" required /><x-kelola.isian nama="sampai" label="Sampai" jenis="date" min="{{ now()->toDateString() }}" petunjuk="Kosongkan untuk satu hari." /></div>
      <x-kelola.isian nama="alasan" label="Alasan, dibaca pembeli" maxlength="80" placeholder="Misalnya libur Lebaran" /><div><button class="tombol tombol-gelap">Catat libur</button></div></form>
  </div>
</div>
@endsection
