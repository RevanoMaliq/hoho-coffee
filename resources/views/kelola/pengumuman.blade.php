@extends('rangka.kelola')
@section('judul', 'Pengumuman')
@section('isi')
<x-kelola.judul judul="Pengumuman" ket="Satu kalimat di bagian atas website. Hilang sendiri setelah tanggal terakhirnya." />
<div class="kisi dua">
  @if ($announcements->isEmpty())<p class="kosong-panel">Belum ada pengumuman.</p>@else
  <ul class="bidang daftar">
    @foreach ($announcements as $satu)
      @php $kini = $satu->is_active && $satu->starts_on->lte(today()) && $satu->ends_on->gte(today()); @endphp
      <li><details @if (old('_baris') === (string) $satu->id) open @endif><summary><span><strong>{{ $satu->message }}</strong><small>{{ $satu->store?->name ?? 'Semua gerai' }}, {{ tanggal($satu->starts_on, 'D MMMM') }} sampai {{ tanggal($satu->ends_on, 'D MMMM YYYY') }}</small></span><span class="cap cap-{{ $kini ? 'aktif' : 'mati' }}">{{ $kini ? 'Tampil' : ($satu->is_active && $satu->starts_on->gt(today()) ? 'Nanti' : 'Tidak tampil') }}</span><x-ikon nama="kanan" ukuran="20" /></summary>
        <form class="formulir" method="post" action="{{ route('kelola.pengumuman.perbarui', $satu) }}">@csrf @method('put')<input type="hidden" name="_baris" value="{{ $satu->id }}">
          <x-kelola.isian nama="pesan" label="Isi" jenis="textarea" :nilai="$satu->message" :baris="$satu->id" maxlength="160" required />
          <div class="sebaris tiga"><x-kelola.pilihan nama="gerai" label="Gerai" :pilihan="$stores->pluck('name', 'id')" kosong="Semua gerai" :nilai="$satu->store_id" :baris="$satu->id" /><x-kelola.isian nama="mulai" label="Mulai" jenis="date" :nilai="$satu->starts_on->toDateString()" :baris="$satu->id" required /><x-kelola.isian nama="sampai" label="Sampai" jenis="date" :nilai="$satu->ends_on->toDateString()" :baris="$satu->id" required /></div>
          <x-kelola.centang nama="aktif" label="Tampilkan" :nilai="$satu->is_active" :baris="$satu->id" />
          <div class="berjajar"><button class="tombol tombol-gelap tombol-kecil">Simpan</button><button class="tombol tombol-teks tombol-kecil" form="hapus-{{ $satu->id }}">Hapus</button></div></form>
        <form id="hapus-{{ $satu->id }}" method="post" action="{{ route('kelola.pengumuman.hapus', $satu) }}">@csrf @method('delete')</form></details></li>
    @endforeach
  </ul>
  @endif
  <form class="bidang formulir" method="post" action="{{ route('kelola.pengumuman.simpan') }}">
    @csrf<input type="hidden" name="_baris" value="baru"><h2>Pengumuman baru</h2>
    <x-kelola.isian nama="pesan" label="Isi" jenis="textarea" baris="baru" maxlength="160" required placeholder="Misalnya gerai Tunjungan tutup lebih awal malam ini" />
    <x-kelola.pilihan nama="gerai" label="Gerai" :pilihan="$stores->pluck('name', 'id')" kosong="Semua gerai" baris="baru" />
    <div class="sebaris"><x-kelola.isian nama="mulai" label="Mulai" jenis="date" :nilai="now()->toDateString()" baris="baru" required /><x-kelola.isian nama="sampai" label="Sampai" jenis="date" :nilai="now()->addDays(6)->toDateString()" baris="baru" required /></div>
    <input type="hidden" name="aktif" value="1"><div><button class="tombol tombol-utama">Tampilkan</button></div>
  </form>
</div>
@endsection
