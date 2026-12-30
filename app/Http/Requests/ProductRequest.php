<?php

namespace App\Http\Requests;

use App\Models\Product;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProductRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        // Harga boleh diketik "25.000".
        $price = $this->input('harga');
        $this->merge(['harga' => is_string($price) ? preg_replace('/\D/', '', $price) : null]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'nama' => ['required', 'string', 'max:60'],
            'harga' => ['required', 'integer', 'between:500,2000000'],
            'kategori' => ['required', 'integer', 'exists:categories,id'],
            'keterangan' => ['nullable', 'string', 'max:200'],
            'macam' => ['required', Rule::in(['minuman', 'makanan'])],
            'ilustrasi' => ['nullable', 'string', 'max:40', 'regex:/^[a-z0-9-]+$/'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:6144', 'dimensions:min_width=200,min_height=200,max_width=8000,max_height=8000'],
            'label' => ['array'], 'label.*' => [Rule::in(array_keys(Product::TAGS))],
            'rasa' => ['array'], 'rasa.*' => ['integer', 'between:0,5'],
            'mengandung' => ['nullable', 'string', 'max:120'],
            'catatan' => ['nullable', 'string', 'max:160'],
            'pilihan' => ['array'], 'pilihan.*' => ['integer', 'exists:option_groups,id'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['mengandung' => 'bahan yang perlu diketahui', 'macam' => 'jenis', 'rasa.*' => 'ukuran rasa', 'label.*' => 'label', 'pilihan.*' => 'pilihan racikan'];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['foto.dimensions' => 'Foto paling kecil 200 x 200 piksel.', 'foto.max' => 'Foto paling besar 6 MB.'];
    }

    /** @return array<string, mixed> */
    public function product(): array
    {
        $data = $this->validated();
        $isDrink = $data['macam'] === 'minuman';
        $contains = array_values(array_unique(array_filter(array_map('trim', explode(',', mb_strtolower($data['mengandung'] ?? ''))))));

        return [
            'name' => $data['nama'], 'price' => (int) $data['harga'], 'category_id' => (int) $data['kategori'], 'description' => $data['keterangan'] ?? null, 'kind' => $data['macam'],
            'art' => $data['ilustrasi'] ?? null, 'tags' => array_values($data['label'] ?? []), 'contains' => $contains, 'note' => $data['catatan'] ?? null,
            'taste' => $isDrink ? collect(Product::TASTES)->map(fn ($label, $key) => (int) ($data['rasa'][$key] ?? 0))->all() : null,
            'is_favorite' => $this->boolean('favorit'), 'is_active' => $this->boolean('aktif'), 'price_source' => $this->boolean('harga_pasti') ? 'gerai' : null,
        ];
    }
}
