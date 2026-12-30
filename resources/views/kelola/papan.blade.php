@extends('rangka.kelola')
@section('judul', 'Papan barista')
@push('skrip')@vite('resources/kelola/papan.tsx')@endpush
@section('isi')
@php $pilih = $panel->user()->role->seesAllStores() && $panel->stores()->where('is_active', true)->count() > 1; @endphp
@if ($pilih)<div class="papan-gerai"><x-kelola.pilih-gerai tunggal /></div>@endif
<div id="papan" data-alamat="{{ json_encode(['isi' => route('kelola.papan.isi'), 'aksi' => route('kelola.papan.aksi', 'TOKEN'), 'jeda' => route('kelola.papan.jeda'), 'contoh' => config('hoho.prototype') ? route('kelola.papan.contoh') : null, 'judul' => $pilih ? 'Papan barista' : $store->name]) }}"><h1>Papan barista {{ $store->name }}</h1><p>Memuat antrean…</p></div>
<script type="application/json" id="awal">{!! json_encode(['products' => $photos], JSON_HEX_TAG) !!}</script>
@endsection
