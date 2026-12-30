@props(['produk', 'ukuran'])
{{-- Meminta peramban mengunduh gambar menu yang pertama terlihat bersamaan dengan skripnya. --}}
@use('App\Support\Artwork')
@foreach ($produk as $satu)
@continue($satu->photo || ! Artwork::srcset(Artwork::nameOf($satu)))
<link rel="preload" as="image" href="{{ Artwork::url(Artwork::nameOf($satu)) }}" imagesrcset="{{ Artwork::srcset(Artwork::nameOf($satu)) }}" imagesizes="{{ $ukuran }}">
@endforeach
