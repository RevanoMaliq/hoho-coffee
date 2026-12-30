@php
    use Illuminate\Support\Facades\Gate;

    /* rute, tulisan, ikon, izin. Lencana pesanan baru menempel di papan. */
    $kelompok = [
        '' => [
            ['kelola.ringkasan', 'Ringkasan', 'ringkasan', 'lihat-laporan'], ['kelola.papan', 'Papan barista', 'papan', null], ['kelola.kasir', 'Kasir', 'kasir', null],
            ['kelola.pesanan.index', 'Pesanan', 'nota', null], ['kelola.habis', 'Menu habis', 'habis', null],
        ],
        'Menu' => [['kelola.menu.index', 'Menu dan harga', 'gelas', 'kelola-menu'], ['kelola.pilihan.index', 'Pilihan racikan', 'atur', 'kelola-menu'], ['kelola.kategori.index', 'Kategori', 'kategori', 'kelola-menu']],
        'Pelanggan' => [
            ['kelola.voucher.index', 'Voucher', 'tiket', 'kelola-menu'], ['kelola.pelanggan', 'Pelanggan', 'orang', 'lihat-laporan'],
            ['kelola.pendapat', 'Pendapat', 'bintang', 'lihat-laporan'], ['kelola.pengumuman.index', 'Pengumuman', 'pengeras', 'kelola-gerai'],
        ],
        'Gerai' => [['kelola.gerai.index', 'Gerai dan jam buka', 'pin', 'kelola-gerai'], ['kelola.meja.index', 'Meja dan kode QR', 'qr', 'kelola-gerai']],
        'Pemilik' => [
            ['kelola.laporan', 'Laporan', 'laporan', 'lihat-laporan'], ['kelola.pengguna.index', 'Pengguna', 'orangsatu', 'kelola-pengguna'],
            ['kelola.pengaturan', 'Aturan', 'kunci', 'kelola-pengaturan'], ['kelola.riwayat', 'Riwayat perubahan', 'riwayat', 'kelola-pengguna'],
        ],
    ];
    $kelompok = array_filter(array_map(fn ($isi) => array_filter($isi, fn ($baris) => $baris[3] === null || Gate::allows($baris[3])), $kelompok));
    if (! Gate::allows('lihat-laporan')) { $kelompok = ['' => array_merge(...array_values($kelompok))]; }
    $di = fn (string $rute) => request()->routeIs($rute, str_ends_with($rute, '.index') ? substr($rute, 0, -5).'*' : $rute);
    $bawah = Gate::allows('lihat-laporan')
        ? [['kelola.ringkasan', 'Ringkasan', 'ringkasan'], ['kelola.papan', 'Papan', 'papan'], ['kelola.pesanan.index', 'Pesanan', 'nota'], ['kelola.laporan', 'Laporan', 'laporan']]
        : [['kelola.papan', 'Papan', 'papan'], ['kelola.kasir', 'Kasir', 'kasir'], ['kelola.pesanan.index', 'Pesanan', 'nota'], ['kelola.habis', 'Habis', 'habis']];
    $akun = $panel->user();
@endphp
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <meta name="robots" content="noindex, nofollow">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <meta name="theme-color" content="#28331f">
  <title>@yield('judul'), kelola HOHO Coffee</title>
  <link rel="icon" href="/favicon.svg" type="image/svg+xml">
  @vite(['resources/kelola/kelola.css', 'resources/kelola/kelola.tsx'])
  @stack('skrip')
</head>
<body data-denyut="{{ route('kelola.denyut') }}" data-terakhir="{{ $denyut['terakhir'] }}" @unless ($di('kelola.papan')) data-papan="{{ route('kelola.papan') }}" @endunless>
<a class="lompat" href="#isi">Langsung ke isi</a>
@if (config('hoho.prototype'))<aside class="pita" aria-label="Keterangan prototipe">Prototipe oleh Revano Maliq. Pesanan, pelanggan, dan angka di sini contoh buatan, bukan data HOHO Coffee.</aside>@endif

<header class="kepala">
  <a class="merek" href="{{ route('kelola.ringkasan') }}"><x-tanda /><span>HOHO Coffee<small>{{ $panel->store()?->name ?? 'Semua gerai' }}</small></span></a>
  <button type="button" popovertarget="sisi" aria-label="Buka menu"><x-ikon nama="menu" ukuran="26" /></button>
</header>

<nav class="sisi" id="sisi" popover aria-label="Menu panel">
  <a class="merek" href="{{ route('kelola.ringkasan') }}"><x-tanda /><span>HOHO Coffee<small>Kelola gerai</small></span></a>
  @if ($akun->role->seesAllStores())<x-kelola.pilih-gerai />@endif
  @foreach ($kelompok as $nama => $isi)
    @if ($nama)<h2>{{ $nama }}</h2>@endif
    <ul>
      @foreach ($isi as [$rute, $tulisan, $ikon])
        <li><a href="{{ route($rute) }}" @if ($di($rute)) aria-current="page" @endif><x-ikon :nama="$ikon" />{{ $tulisan }}@if ($rute === 'kelola.papan')<b class="lencana-angka" data-lencana-baru>{{ $denyut['baru'] ?: '' }}</b>@endif</a></li>
      @endforeach
    </ul>
  @endforeach
  <div class="akun">
    <p>{{ $akun->name }}<small>{{ $akun->role->label() }}{{ $akun->store ? ', '.$akun->store->name : '' }}</small></p>
    <ul>
      <li><a href="{{ route('kelola.profil') }}" @if ($di('kelola.profil')) aria-current="page" @endif><x-ikon nama="kunci" />Profil dan kata sandi</a></li>
      <li><a href="/" target="_blank" rel="noopener"><x-ikon nama="layar" />Buka website</a></li>
      <li><form method="post" action="{{ route('kelola.keluar') }}">@csrf<button type="submit"><x-ikon nama="keluar" />Keluar</button></form></li>
    </ul>
  </div>
</nav>

<main class="isi" id="isi">
  @yield('isi')
</main>

<nav class="bawah" aria-label="Menu cepat">
  @foreach ($bawah as [$rute, $tulisan, $ikon])
    <a href="{{ route($rute) }}" @if ($di($rute)) aria-current="page" @endif><x-ikon :nama="$ikon" />{{ $tulisan }}@if ($rute === 'kelola.papan')<b class="lencana-angka" data-lencana-baru>{{ $denyut['baru'] ?: '' }}</b>@endif</a>
  @endforeach
  <button type="button" popovertarget="sisi"><x-ikon nama="menu" />Lainnya</button>
</nav>
<div class="kabar-server" id="kabar" role="status" @if (session('kabar')) data-pesan="{{ session('kabar') }}" @endif></div>
</body>
</html>
