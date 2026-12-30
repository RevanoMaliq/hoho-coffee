@if ($paginator->hasPages())
<nav class="halaman-nomor" aria-label="Halaman">
  @if ($paginator->onFirstPage())<span></span>@else<a class="tombol tombol-tipis tombol-kecil" href="{{ $paginator->previousPageUrl() }}" rel="prev">Sebelumnya</a>@endif
  <span>Halaman {{ $paginator->currentPage() }} dari {{ $paginator->lastPage() }}</span>
  @if ($paginator->hasMorePages())<a class="tombol tombol-tipis tombol-kecil" href="{{ $paginator->nextPageUrl() }}" rel="next">Berikutnya</a>@else<span></span>@endif
</nav>
@endif
