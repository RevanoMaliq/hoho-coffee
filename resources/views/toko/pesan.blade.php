@extends('toko.rangka')
@push('kepala')
<x-muat-gambar :produk="$products->take(2)" ukuran="(min-width: 1000px) 230px, 42vw" />
@endpush
@section('isi')
<h1>Pesan HOHO Coffee</h1>
<p>{{ $description }}</p>
<h2>Sering disebut pengunjung</h2>
<ul>@foreach ($products as $p)<li><a href="{{ route('menu.lihat', $p) }}">{{ $p->name }}</a>, {{ rupiah($p->price) }}</li>@endforeach</ul>
<h2>Gerai</h2>
@include('toko.daftar-gerai')
@endsection
