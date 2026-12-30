@extends('rangka.kelola')
@section('judul', 'Menu habis')
@section('isi')
<x-kelola.judul judul="Menu habis" ket="Yang ditandai habis langsung hilang dari website. Habis hari ini kembali sendiri setelah gerai tutup.">
  @if ($panel->user()->role->seesAllStores())<x-kelola.pilih-gerai tunggal />@else<span class="cap cap-menunggu_bayar">{{ $store->name }}</span>@endif
</x-kelola.judul>
<div class="saringan"><label class="cari"><span class="tersembunyi">Cari menu</span><x-ikon nama="cari" /><input type="search" placeholder="Cari menu" data-saring="#menu-habis"></label></div>
<p class="redup" data-jumlah-habis style="margin-bottom: 12px">{{ $stops->isEmpty() ? 'Semua menu tersedia' : $stops->count().' menu sedang habis' }}</p>
<div class="kolom" id="menu-habis">
  @foreach ($categories as $kategori)
    <section class="bidang" data-kelompok>
      <h2>{{ $kategori->name }}</h2>
      <ul class="daftar habis-daftar">
        @foreach ($kategori->products as $satu)
          @php $berhenti = $stops->get($satu->id); $kini = ! $berhenti ? 'ada' : ($berhenti->until ? 'hari-ini' : 'lama'); @endphp
          <li data-cari="{{ mb_strtolower($satu->name) }}"><h3>{{ $satu->name }}</h3>
            <form method="post" action="{{ route('kelola.habis.ubah', $satu) }}" data-langsung data-nama="{{ $satu->name }}">@csrf<input type="hidden" name="gerai" value="{{ $store->id }}">
              <div class="keadaan" role="group" aria-label="{{ $satu->name }}">@foreach (App\Http\Controllers\Kelola\StopController::STATES as $kode => $tulisan)<button name="keadaan" value="{{ $kode }}" aria-pressed="{{ $kode === $kini ? 'true' : 'false' }}">{{ $tulisan }}</button>@endforeach</div></form></li>
        @endforeach
      </ul>
    </section>
  @endforeach
</div>
@endsection
