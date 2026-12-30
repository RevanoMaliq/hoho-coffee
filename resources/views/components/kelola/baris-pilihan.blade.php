@props(['kunci', 'satu' => [], 'bawaan' => false])
<div class="baris-pilihan">
  <input type="text" name="isi[{{ $kunci }}][nama]" value="{{ $satu['nama'] ?? '' }}" maxlength="40" placeholder="Nama pilihan" aria-label="Nama pilihan">
  <span class="dengan-satuan"><span class="depan">+Rp</span><input type="text" inputmode="numeric" name="isi[{{ $kunci }}][harga]" value="{{ ($satu['harga'] ?? '') === '' ? '' : angka((int) preg_replace('/\D/', '', $satu['harga'])) }}" placeholder="0" aria-label="Harga tambahan" data-rupiah></span>
  <select name="isi[{{ $kunci }}][pengaruh]" aria-label="Pengaruh pada gambar"><option value="">Gambar tidak berubah</option>@foreach (App\Models\Option::EFFECTS as $kode => $tulisan)<option value="{{ $kode }}" @selected(($satu['pengaruh'] ?? '') === $kode)>{{ $tulisan }}</option>@endforeach</select>
  <label class="bulat-pilih"><input type="radio" name="bawaan" value="{{ $kunci }}" @checked($bawaan)>Bawaan</label>
  <label class="centang"><input type="checkbox" name="isi[{{ $kunci }}][aktif]" value="1" @checked(! empty($satu['aktif']))><span>Aktif</span></label>
</div>
