@props(['menyala' => 0, 'jumlah' => 8, 'nama' => null])
{{-- Deret lampu: satu menyala untuk satu pesanan di antrean, atau satu minuman di kartu setia. --}}
<span class="lampu-baris" @if ($nama) role="img" aria-label="{{ $nama }}" @else aria-hidden="true" @endif>@for ($i = 0; $i < $jumlah; $i++)<i @class(['nyala' => $i < $menyala])></i>@endfor</span>
