@extends('rangka.kelola')
@section('judul', ($cups ? 'Label ' : 'Struk ').$order->label())
@section('isi')
<div class="lembar-cetak">
  <div class="alat-cetak">
    <a class="tombol" href="{{ route('kelola.pesanan.lihat', $order) }}"><x-ikon nama="kiri" />Kembali</a>
    <a class="tombol" href="{{ route('kelola.pesanan.cetak', $cups ? $order : [$order, 'isi' => 'gelas']) }}">{{ $cups ? 'Lihat struk' : 'Lihat label gelas' }}</a>
    <button type="button" class="tombol tombol-utama" data-cetak><x-ikon nama="cetak" />Cetak</button>
  </div>
  @if ($cups)
    @php $gelas = $order->items->where('kind', 'minuman')->flatMap(fn ($i) => array_fill(0, $i->quantity, $i))->values(); @endphp
    @if ($gelas->isEmpty())<p class="kosong-panel">Pesanan ini tidak punya minuman.</p>@endif
    <ul class="label-gelas">
      @foreach ($gelas as $ke => $satu)
        <li><header><span>{{ $order->label() }}</span><span>{{ $ke + 1 }}/{{ $gelas->count() }}</span></header><div><strong>{{ $satu->name }}</strong><br>{{ $satu->optionText() }}{{ $satu->note ? ($satu->optionText() ? '. ' : '').$satu->note : '' }}</div>
          <footer><span>{{ $satu->person ?? $order->customer_name }}</span><span>{{ $order->table_name ? "Meja {$order->table_name}" : $order->method->label() }}, {{ jam($order->created_at) }}</span></footer></li>
      @endforeach
    </ul>
  @else
    <article class="struk">
      <p class="tengah"><b>HOHO Coffee {{ $order->store->name }}</b><br>{{ $order->store->address }}</p>
      <hr><h1>{{ $order->label() }}</h1>
      <p class="tengah">{{ $order->customer_name }}, {{ mb_strtolower($order->method->label()) }}{{ $order->table_name ? " meja {$order->table_name}" : '' }}<br>{{ tanggal($order->created_at, 'D MMMM YYYY') }} pukul {{ jam($order->created_at) }}</p>
      <hr>
      <ul>@foreach ($order->items as $satu)<li><span>{{ $satu->quantity }}x {{ $satu->name }}@if ($satu->optionText())<small>{{ $satu->optionText() }}</small>@endif</span><span>{{ angka($satu->subtotal()) }}</span></li>@endforeach</ul>
      <hr>
      @if ($order->reward_discount + $order->voucher_discount)<p class="jajar"><span>Potongan</span><span>-{{ angka($order->reward_discount + $order->voucher_discount) }}</span></p>@endif
      @if ($order->delivery_fee)<p class="jajar"><span>Ongkir</span><span>{{ angka($order->delivery_fee) }}</span></p>@endif
      <p class="jajar total"><span>Total</span><span>{{ rupiah($order->total) }}</span></p>
      <p class="jajar"><span>{{ $order->payment_method->label() }}</span><span>{{ $order->payment_status->label() }}</span></p>
      @if (config('hoho.prototype'))<hr><p class="tengah">Contoh prototipe, bukan bukti pembayaran.</p>@endif
    </article>
  @endif
</div>
@endsection
