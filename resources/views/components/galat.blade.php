@props(['kecuali' => []])
{{-- Ringkasan kesalahan di atas halaman. Isian yang salah juga diberi tanda di tempatnya. --}}
@php $pesan = collect($errors->getMessages())->except($kecuali)->flatten()->unique(); @endphp
@if ($pesan->isNotEmpty())
  <div class="peringatan" role="alert">
    @if ($pesan->count() === 1)
      {{ $pesan->first() }}
    @else
      <ul>@foreach ($pesan as $baris)<li>{{ $baris }}</li>@endforeach</ul>
    @endif
  </div>
@endif
