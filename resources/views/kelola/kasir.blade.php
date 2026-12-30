@extends('rangka.kelola')
@section('judul', 'Kasir')
@push('skrip')@vite('resources/kelola/kasir.tsx')@endpush
@section('isi')
<x-kelola.judul judul="Kasir" ket="Pesanan yang diucapkan di kasir ikut masuk ke papan, jadi perkiraan tunggu di website tetap benar.">
  @if ($panel->user()->role->seesAllStores())<x-kelola.pilih-gerai tunggal />@endif
</x-kelola.judul>
<div id="kasir" data-url="{{ route('kelola.kasir.simpan') }}" data-gerai="{{ $store->slug }}" data-meja="{{ $tables->toJson() }}"><p>Memuat menu…</p></div>
<script type="application/json" id="awal">{!! $catalog !!}</script>
@endsection
