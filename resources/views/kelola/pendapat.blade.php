@extends('rangka.kelola')
@section('judul', 'Pendapat')
@section('isi')
@php $tetap = $period->query(); $puncak = max(1, $scores->max()); @endphp
<x-kelola.judul judul="Pendapat pembeli" ket="Dikirim setelah pesanan selesai dan hanya terlihat di sini." />
<x-galat />
<form class="saringan" method="get">
  <div class="keping"><a href="{{ route('kelola.pendapat', $tetap) }}" @empty ($filters['nilai']) aria-current="page" @endempty>Semua<small>{{ angka($total) }}</small></a>@foreach ($scores as $nilai => $jumlah)<a href="{{ route('kelola.pendapat', [...$tetap, 'nilai' => $nilai]) }}" @if ((int) ($filters['nilai'] ?? 0) === $nilai) aria-current="page" @endif>{{ App\Models\Feedback::SCORES[$nilai] }}<small>{{ angka($jumlah) }}</small></a>@endforeach</div>
  <div class="baris-saring"><input type="hidden" name="nilai" value="{{ $filters['nilai'] ?? '' }}"><div class="rentang"><input type="date" name="dari" value="{{ $period->from->toDateString() }}" aria-label="Dari tanggal" data-kirim><span>sampai</span><input type="date" name="sampai" value="{{ $period->to->toDateString() }}" aria-label="Sampai tanggal" data-kirim></div></div>
</form>
@if (! $total)
  <p class="kosong-panel">Belum ada pendapat {{ $period->text() }}.</p>
@else
  <div class="kisi dua">
    <ul class="bidang daftar">
      @forelse ($feedback as $satu)
        <li><div><h2><a href="{{ route('kelola.pesanan.lihat', $satu->order) }}">{{ $satu->order->label() }} {{ $satu->order->customer_name }}</a></h2>@if ($satu->message)<p class="kutipan" style="color: inherit">{{ $satu->message }}</p>@endif<p>{{ implode(', ', array_map(fn ($t) => App\Models\Feedback::TAGS[$t] ?? $t, $satu->tags ?? [])) }}</p></div>
          <div class="aksi-baris"><span class="cap {{ [1 => 'cap-batal', 2 => 'cap-menunggu_bayar', 3 => 'cap-lunas'][$satu->score] }}">{{ App\Models\Feedback::SCORES[$satu->score] }}</span><small class="redup">{{ tanggal($satu->created_at, 'D MMM') }}</small></div></li>
      @empty
        <li>Tidak ada pendapat dengan nilai ini.</li>
      @endforelse
    </ul>
    <div class="tumpuk">
      <section class="bidang"><h2>Nilai</h2>@foreach ($scores as $nilai => $jumlah)<div class="nilai-baris"><span>{{ App\Models\Feedback::SCORES[$nilai] }}</span><i style="--lebar: {{ round($jumlah / $puncak * 100, 1) }}%"></i><b>{{ angka($jumlah) }}</b></div>@endforeach</section>
      @if ($tags->isNotEmpty())
        <section class="bidang"><h2>Yang dibicarakan</h2><table class="tabel"><thead><tr><th>Tentang</th><th class="n">Enak</th><th class="n">Belum puas</th></tr></thead><tbody>@foreach ($tags as $tag)<tr><th>{{ $tag['name'] }}</th><td class="n">{{ angka($tag['good']) }}</td><td class="n">{{ angka($tag['bad']) }}</td></tr>@endforeach</tbody></table></section>
      @endif
    </div>
  </div>
  {{ $feedback->links() }}
@endif
@endsection
