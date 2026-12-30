@extends('rangka.kelola')
@section('judul', 'Riwayat perubahan')
@section('isi')
<x-kelola.judul judul="Riwayat perubahan" ket="Siapa mengubah apa, supaya harga yang tiba-tiba berubah bisa ditelusuri." />
<form class="saringan" method="get"><div class="baris-saring">
  <label><span class="tersembunyi">Jenis</span><select name="jenis" data-kirim><option value="">Semua perubahan</option>@foreach ($groups as $kode => $tulisan)<option value="{{ $kode }}" @selected(($filters['jenis'] ?? '') === $kode)>{{ $tulisan }}</option>@endforeach</select></label>
  <label><span class="tersembunyi">Pengguna</span><select name="pengguna" data-kirim><option value="">Semua pengguna</option>@foreach ($users as $satu)<option value="{{ $satu->id }}" @selected((int) ($filters['pengguna'] ?? 0) === $satu->id)>{{ $satu->name }}</option>@endforeach</select></label>
</div></form>
@forelse ($logs->groupBy(fn ($l) => $l->created_at->toDateString()) as $hari => $isi)
  <section class="bidang" style="margin-bottom: 14px"><h2>{{ tanggal($hari, 'dddd, D MMMM YYYY') }}</h2><ol class="jejak">@foreach ($isi as $satu)<li>{{ $satu->description }}<small>{{ jam($satu->created_at) }}, {{ $satu->user?->name ?? 'Sistem' }}</small></li>@endforeach</ol></section>
@empty
  <p class="kosong-panel">Belum ada perubahan yang tercatat.</p>
@endforelse
{{ $logs->links() }}
@endsection
