@props(['baris'])
{{-- Tiap baris: nama, nilai (menentukan panjang batang), teks, dan boleh ada art serta jenis. --}}
@php $puncak = max(1, collect($baris)->max('nilai')); @endphp
<ul class="peringkat">
  @foreach ($baris as $satu)
    <li>@isset ($satu['jenis'])<x-kelola.gambar :art="$satu['art']" :jenis="$satu['jenis']" />@endisset<span>{{ $satu['nama'] }}</span><b>{{ $satu['teks'] }}</b><i style="--lebar: {{ round($satu['nilai'] / $puncak * 100, 1) }}%"></i></li>
  @endforeach
</ul>
