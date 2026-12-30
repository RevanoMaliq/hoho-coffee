@props(['nama', 'label', 'pilihan', 'nilai' => null, 'kosong' => null, 'petunjuk' => null, 'baris' => null])
@php
    $kunci = str_replace(['[', ']'], ['.', ''], $nama);
    $id = 'isian-'.str_replace('.', '-', $kunci).($baris === null ? '' : "-{$baris}");
    $milik = $baris === null || (string) old('_baris') === (string) $baris;
    $isi = (string) ($milik ? old($kunci, $nilai) : $nilai);
    $salah = $milik && $errors->has($kunci);
@endphp
<div class="isian">
  <label for="{{ $id }}">{{ $label }}</label>
  <select {{ $attributes->merge(['id' => $id, 'name' => $nama, 'aria-invalid' => $salah ? 'true' : null]) }}>
    @if ($kosong !== null)<option value="">{{ $kosong }}</option>@endif
    @foreach ($pilihan as $kode => $tulisan)<option value="{{ $kode }}" @selected((string) $kode === $isi)>{{ $tulisan }}</option>@endforeach
  </select>
  @if ($petunjuk)<small>{{ $petunjuk }}</small>@endif
  @if ($salah)<p class="salah">{{ $errors->first($kunci) }}</p>@endif
</div>
