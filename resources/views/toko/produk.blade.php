@extends('toko.rangka')
@section('isi')
<h1>{{ $product->name }}</h1>
<p>{{ $product->description }}</p>
<p>{{ rupiah($product->price) }}</p>
@if ($product->contains)<p>Mengandung {{ implode(', ', $product->contains) }}.</p>@endif
@endsection
@unless (config('hoho.prototype'))
@push('kepala')
<script type="application/ld+json">{!! json_encode(['@context' => 'https://schema.org', '@type' => 'MenuItem', 'name' => $product->name, 'description' => $product->description, 'offers' => ['@type' => 'Offer', 'price' => $product->price, 'priceCurrency' => 'IDR']], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endpush
@endunless
