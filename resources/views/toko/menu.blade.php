@extends('toko.rangka')
@push('kepala')
<x-muat-gambar :produk="$categories->flatMap->products->take(2)" ukuran="(min-width: 1000px) 250px, (min-width: 640px) 30vw, 46vw" />
@endpush
@section('isi')
<h1>Menu HOHO Coffee</h1>
@foreach ($categories as $c)
@continue($c->products->isEmpty())
<h2>{{ $c->name }}</h2>
<ul>@foreach ($c->products as $p)<li><a href="{{ route('menu.lihat', $p) }}">{{ $p->name }}</a>, {{ rupiah($p->price) }}. {{ $p->description }}</li>@endforeach</ul>
@endforeach
@endsection
