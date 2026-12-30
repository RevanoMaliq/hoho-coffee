@props(['art' => null, 'jenis' => 'minuman', 'foto' => null, 'pengaruh' => null])
<gambar-menu class="gambar-menu" art="{{ $art }}" jenis="{{ $jenis }}" @if ($foto) foto="{{ $foto }}" @endif @if ($pengaruh) pengaruh="{{ $pengaruh }}" @endif aria-hidden="true"></gambar-menu>
