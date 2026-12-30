@props(['data', 'nama'])
{{-- Batang penjualan. Satu warna untuk satu ukuran, angka tepatnya muncul saat ditunjuk atau di tabel di bawahnya. --}}
@php
    $batang = $data['bars'];
    $jumlah = count($batang);
    $tinggi = max(array_column($batang, 'value') ?: [0]);
    $kasar = max($tinggi / 4, 1);
    $pangkat = 10 ** floor(log10($kasar));
    $langkah = collect([1, 2, 2.5, 5, 10])->map(fn ($k) => $k * $pangkat)->first(fn ($k) => $k >= $kasar);
    $puncak = max($langkah, ceil($tinggi / $langkah) * $langkah);
    // Tulisan di bawah batang dijarangkan supaya tidak bertumpuk. Batang terakhir selalu bertulisan.
    $lebar = max(1, (int) ceil($jumlah / 15));
    $sempit = $lebar * max(1, (int) ceil($jumlah / ($lebar * 7)));
@endphp
<div class="wadah-grafik">
  <div class="grafik" data-grafik tabindex="0" role="img" aria-label="{{ $nama }}. Paling tinggi {{ rupiah($tinggi) }}. Angka lengkap ada di tabel di bawah grafik.">
    <div class="bidang-gambar">
      @for ($garis = 0; $garis <= $puncak; $garis += $langkah)
        <div class="garis-bantu" style="bottom: {{ $garis / $puncak * 100 }}%"><span>{{ $garis ? rupiah_singkat($garis) : 0 }}</span></div>
      @endfor
      <div class="batang">
        @foreach ($batang as $satu)
          <span data-nilai="{{ rupiah($satu['value']) }}" data-nama="{{ $satu['full'] }}, {{ angka($satu['extra']) }} pesanan">@if ($satu['value'])<i style="height: {{ round($satu['value'] / $puncak * 100, 2) }}%"></i>@endif</span>
        @endforeach
      </div>
    </div>
    <div class="sumbu" aria-hidden="true">
      @foreach ($batang as $ke => $satu)
        @php $dariKanan = $jumlah - 1 - $ke; @endphp
        <span @class(['selang' => $dariKanan % $sempit])>@if ($dariKanan % $lebar === 0){!! str_replace(' ', '<br>', e($satu['label'])) !!}@endif</span>
      @endforeach
    </div>
  </div>
  <details class="tabel-data"><summary>Lihat sebagai tabel</summary>
    <table class="tabel"><thead><tr><th>{{ ucfirst($data['unit']) }}</th><th class="n">Penjualan</th><th class="n">Pesanan</th></tr></thead>
      <tbody>@foreach (array_reverse($batang) as $satu)<tr><th>{{ $satu['full'] }}</th><td class="n">{{ rupiah($satu['value']) }}</td><td class="n">{{ angka($satu['extra']) }}</td></tr>@endforeach</tbody></table>
  </details>
</div>
