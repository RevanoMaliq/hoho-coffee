@props(['judul', 'ket' => null, 'balik' => null, 'ke' => 'Kembali'])
@if ($balik)<a class="balik" href="{{ $balik }}"><x-ikon nama="kiri" ukuran="20" />{{ $ke }}</a>@endif
<header class="judul"><h1>{{ $judul }}</h1>{{ $slot }}@if ($ket)<p>{{ $ket }}</p>@endif</header>
