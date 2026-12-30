@props(['nama', 'label', 'nilai' => null, 'jenis' => 'text', 'petunjuk' => null, 'depan' => null, 'belakang' => null, 'baris' => null])
{{-- "baris" membedakan formulir yang berulang di satu halaman, supaya isian yang gagal tidak menyebar ke formulir lain. --}}
@php
    $kunci = str_replace(['[', ']'], ['.', ''], $nama);
    $id = 'isian-'.str_replace('.', '-', $kunci).($baris === null ? '' : "-{$baris}");
    $milik = $baris === null || (string) old('_baris') === (string) $baris;
    $isi = $milik ? old($kunci, $nilai) : $nilai;
    $salah = $milik && $errors->has($kunci);
    $uang = $jenis === 'rupiah';
    if ($uang) { [$isi, $depan] = [($isi ?? '') === '' ? '' : angka((int) preg_replace('/\D/', '', (string) $isi)), $depan ?? 'Rp']; }
    $jelas = implode(' ', array_filter([$salah ? "{$id}-salah" : null, $petunjuk ? "{$id}-petunjuk" : null]));
    $isian = $attributes->merge(['id' => $id, 'name' => $nama, 'aria-invalid' => $salah ? 'true' : null, 'aria-describedby' => $jelas ?: null]);
@endphp
<div class="isian">
  <label for="{{ $id }}">{{ $label }}</label>
  @if ($jenis === 'textarea')
    <textarea {{ $isian->merge(['rows' => 2]) }}>{{ $isi }}</textarea>
  @else
    <span class="dengan-satuan">@if ($depan)<span class="depan">{{ $depan }}</span>@endif<input type="{{ $uang ? 'text' : $jenis }}" value="{{ $isi }}" @if ($uang) inputmode="numeric" autocomplete="off" data-rupiah @endif {{ $isian }}>@if ($belakang)<span class="belakang">{{ $belakang }}</span>@endif</span>
  @endif
  @if ($petunjuk)<small id="{{ $id }}-petunjuk">{{ $petunjuk }}</small>@endif
  @if ($salah)<p class="salah" id="{{ $id }}-salah">{{ $errors->first($kunci) }}</p>@endif
</div>
