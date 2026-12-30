@props(['untuk'])
@error($untuk)<p class="salah" id="salah-{{ str_replace('.', '-', $untuk) }}">{{ $message }}</p>@enderror
