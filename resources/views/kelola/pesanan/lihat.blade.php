@extends('rangka.kelola')
@section('judul', $order->label())
@section('isi')
@php
    use App\Enums\{OrderMethod, OrderStatus, PaymentStatus};
    $lanjut = $order->status === OrderStatus::MenungguBayar ? null : $order->status->next($order->method);
    $mundur = $order->status->isOpen() ? $order->status->previous($order->method) : null;
    $hadiah = $order->reward_discount;
@endphp
<x-kelola.judul :judul="$order->label().' '.$order->customer_name" :balik="route('kelola.pesanan.index')" ke="Semua pesanan"><x-kelola.cap :status="$order->status" /></x-kelola.judul>
<x-galat />
<div class="kisi dua">
  <div class="tumpuk">
    <section class="bidang isi-pesanan">
      <h2>{{ angka($order->item_count) }} barang</h2>
      <ul>
        @foreach ($order->items as $satu)
          <li><x-kelola.gambar :art="$satu->art" :jenis="$satu->kind" :foto="$satu->product?->photoUrl()" :pengaruh="collect($satu->options)->pluck('effect')->filter()->implode(',')" />
            <div><strong>{{ $satu->quantity }}x {{ $satu->name }}</strong>@if ($satu->optionText())<p>{{ $satu->optionText() }}</p>@endif @if ($satu->note)<p><mark>{{ $satu->note }}</mark></p>@endif @if ($satu->person)<p>Untuk {{ $satu->person }}</p>@endif</div>
            <span>{{ rupiah($satu->subtotal()) }}</span></li>
        @endforeach
      </ul>
      @if ($order->note)<p class="catatan-kecil awas" style="margin-top: 10px"><x-ikon nama="catatan" ukuran="20" /><span>{{ $order->note }}</span></p>@endif
    </section>
    <section class="bidang">
      <h2>Pembayaran</h2>
      <dl class="rinci">
        <div><dt>Harga menu</dt><dd>{{ rupiah($order->subtotal) }}</dd></div>
        @if ($hadiah)<div><dt>Minuman gratis dari kartu</dt><dd>-{{ rupiah($hadiah) }}</dd></div>@endif
        @if ($order->voucher_discount)<div><dt>Voucher {{ $order->voucher_code }}</dt><dd>-{{ rupiah($order->voucher_discount) }}</dd></div>@endif
        @if ($order->delivery_fee)<div><dt>Ongkir{{ $order->distance_km ? ', '.angka($order->distance_km, 1).' km' : '' }}</dt><dd>{{ rupiah($order->delivery_fee) }}</dd></div>@endif
        <div class="jumlah"><dt>Total</dt><dd>{{ rupiah($order->total) }}</dd></div>
        <div><dt>{{ $order->payment_method->label() }}</dt><dd><x-kelola.cap :status="$order->payment_status" /></dd></div>
      </dl>
      @if ($order->payment_status === PaymentStatus::PerluDikembalikan)
        <form method="post" action="{{ route('kelola.pesanan.dikembalikan', $order) }}">@csrf<p class="redup" style="margin: 8px 0 12px">Pesanan ini batal setelah dibayar. Kirim balik uangnya ke pembeli, lalu tandai di sini.</p><button class="tombol tombol-gelap">{{ rupiah($order->total) }} sudah dikembalikan</button></form>
      @endif
    </section>
  </div>
  <div class="tumpuk">
    @if ($order->status->isOpen())
      <section class="bidang tumpuk">
        <h2>Langkah berikutnya</h2>
        <form class="tumpuk" method="post" action="{{ route('kelola.pesanan.aksi', $order) }}">
          @csrf
          @if ($order->status === OrderStatus::MenungguBayar)<button class="tombol tombol-utama" name="aksi" value="bayar">Sudah dibayar</button>@endif
          @if ($lanjut)<button class="tombol tombol-utama" name="aksi" value="maju">{{ $lanjut->actionLabel($order->method) }}</button>@endif
          @if ($mundur)<button class="tombol tombol-tipis" name="aksi" value="mundur">{{ $mundur->actionLabel($order->method) }}</button>@endif
        </form>
        <details class="yakin" @if ($errors->has('alasan')) open @endif><summary class="tombol tombol-teks">Batalkan pesanan</summary>
          <form method="post" action="{{ route('kelola.pesanan.aksi', $order) }}">@csrf<input type="hidden" name="aksi" value="batal">
            <x-kelola.isian nama="alasan" label="Alasan, dibaca pembeli" maxlength="160" required placeholder="Misalnya bahan habis" />
            <button class="tombol tombol-utama">Batalkan {{ $order->label() }}</button></form></details>
      </section>
    @endif
    <section class="bidang">
      <h2>Pembeli</h2>
      <dl class="rinci">
        <div><dt>Nama</dt><dd>{{ $order->customer_name }}</dd></div>
        @if ($order->customer_phone)<div><dt>WhatsApp</dt><dd>@if (config('hoho.prototype')){{ $order->phoneDisplay() }}@else<a href="https://wa.me/{{ $order->customer_phone }}" target="_blank" rel="noopener">{{ $order->phoneDisplay() }}</a>@endif</dd></div>@endif
        <div><dt>Cara</dt><dd>{{ $order->method->label() }}{{ $order->table_name ? ", meja {$order->table_name}" : '' }}</dd></div>
        @if ($order->address)<div><dt>Alamat</dt><dd>{{ $order->address }}{{ $order->area ? ", {$order->area}" : '' }}</dd></div>@endif
        @if ($order->scheduled_at)<div><dt>Untuk</dt><dd>{{ tanggal($order->scheduled_at, 'D MMMM') }} pukul {{ jam($order->scheduled_at) }}</dd></div>@endif
        <div><dt>Gerai</dt><dd>{{ $order->store->name }}</dd></div>
        <div><dt>Asal</dt><dd>{{ App\Models\Order::CHANNELS[$order->channel] ?? $order->channel }}{{ $order->user ? ', oleh '.$order->user->name : '' }}</dd></div>
        @if ($order->feedback)<div><dt>Pendapat</dt><dd>{{ App\Models\Feedback::SCORES[$order->feedback->score] }}</dd></div>@endif
      </dl>
      @if ($order->feedback?->message)<p class="kutipan">{{ $order->feedback->message }}</p>@endif
    </section>
    <section class="bidang">
      <h2>Perjalanan pesanan</h2>
      <ol class="jejak">@foreach ($order->events as $langkah)<li>{{ $langkah->status->label() }}<small>{{ tanggal($langkah->created_at, 'D MMM') }} pukul {{ jam($langkah->created_at) }}{{ $langkah->user ? ', '.$langkah->user->name : '' }}{{ $langkah->note ? '. '.$langkah->note : '' }}</small></li>@endforeach</ol>
      @if ($order->cancel_reason)<p class="redup">Alasan batal: {{ $order->cancel_reason }}</p>@endif
    </section>
    <div class="berjajar"><a class="tombol" href="{{ route('kelola.pesanan.cetak', $order) }}"><x-ikon nama="cetak" />Struk</a><a class="tombol" href="{{ route('kelola.pesanan.cetak', [$order, 'isi' => 'gelas']) }}"><x-ikon nama="gelas" />Label gelas</a></div>
  </div>
</div>
@endsection
