@props(['nama', 'ukuran' => 22])
@php
    /* Daftar gambarnya sama dengan yang dipakai aplikasi pembeli. */
    static $gambar;
    $gambar ??= json_decode(file_get_contents(resource_path('app/art/ikon.json')), true);
@endphp
<svg {{ $attributes->merge(['class' => 'ikon']) }} viewBox="0 0 24 24" width="{{ $ukuran }}" height="{{ $ukuran }}" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $gambar[$nama] ?? '' }}"/></svg>
