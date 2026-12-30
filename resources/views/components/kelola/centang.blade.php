@props(['nama', 'label', 'nilai' => false, 'petunjuk' => null, 'baris' => null])
@php
    $kunci = str_replace(['[', ']'], ['.', ''], $nama);
    $milik = $baris === null || (string) old('_baris') === (string) $baris;
    // Sakelar yang mati tidak ikut terkirim, jadi dilihat dulu apakah formulirnya memang baru gagal disimpan.
    $nyala = $milik && session()->hasOldInput() ? (bool) old($kunci) : (bool) $nilai;
@endphp
<label class="centang"><input type="checkbox" name="{{ $nama }}" value="1" @checked($nyala) {{ $attributes }}><span>{{ $label }}@if ($petunjuk)<small>{{ $petunjuk }}</small>@endif</span></label>
