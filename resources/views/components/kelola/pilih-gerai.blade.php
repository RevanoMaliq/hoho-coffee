@props(['tunggal' => false])
{{-- Gerai yang sedang dilihat. "tunggal" untuk halaman yang hanya bisa menampilkan satu gerai. --}}
@php $aktif = $tunggal ? $panel->singleStore()?->id : $panel->storeId(); @endphp
<form method="post" action="{{ route('kelola.gerai-aktif') }}">
  @csrf
  <label class="pilih-gerai"><span class="tersembunyi">Gerai yang dilihat</span><x-ikon nama="pin" ukuran="20" />
    <select name="gerai" data-kirim>
      @unless ($tunggal)<option value="">Semua gerai</option>@endunless
      @foreach ($panel->stores()->where('is_active', true) as $gerai)<option value="{{ $gerai->id }}" @selected($gerai->id === $aktif)>{{ $gerai->name }}</option>@endforeach
    </select><x-ikon nama="bawah" ukuran="20" /></label>
  <noscript><button class="tombol tombol-kecil">Pilih</button></noscript>
</form>
