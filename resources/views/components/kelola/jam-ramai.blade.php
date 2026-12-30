@props(['data'])
{{-- Rata-rata pesanan tiap jam. Makin gelap kotaknya, makin ramai. --}}
@php $puncak = max(0.1, $data['max']); @endphp
@if (! $data['hours'])
  <p class="kosong-panel">Belum ada pesanan di rentang ini.</p>
@else
  <div class="grafik" data-grafik data-baris="{{ count($data['hours']) }}" tabindex="0" aria-label="Rata-rata pesanan menurut hari dan jam. Pakai tombol panah untuk membaca angkanya.">
    <div class="ramai">
      <table>
        <tbody>
          @foreach ($data['rows'] as $hari => $jam)
            <tr><th scope="row">{{ mb_substr(App\Models\Store::WEEKDAYS[$hari], 0, 3) }}</th>
              @foreach ($jam as $pukul => $rata)<td style="--n: {{ round($rata / $puncak, 3) }}" data-nilai="{{ angka($rata, 1) }} pesanan" data-nama="{{ App\Models\Store::WEEKDAYS[$hari] }} pukul {{ sprintf('%02d.00', $pukul) }} sampai {{ sprintf('%02d.00', ($pukul + 1) % 24) }}"><span class="tersembunyi">{{ angka($rata, 1) }}</span></td>@endforeach</tr>
          @endforeach
        </tbody>
        <thead><tr><th><span class="tersembunyi">Hari</span></th>@foreach ($data['hours'] as $ke => $pukul)<th scope="col">@if ($ke % 2 === 0){{ sprintf('%02d', $pukul) }}@else<span class="tersembunyi">{{ $pukul }}</span>@endif</th>@endforeach</tr></thead>
      </table>
    </div>
    <p class="ramai-kunci" aria-hidden="true">Sepi <i></i> Ramai, paling banyak {{ angka($data['max'], 1) }} pesanan per jam</p>
  </div>
@endif
