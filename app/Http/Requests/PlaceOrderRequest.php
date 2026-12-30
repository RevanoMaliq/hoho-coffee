<?php

namespace App\Http\Requests;

use App\Enums\OrderMethod;
use App\Enums\PaymentMethod;
use App\Support\Phone;
use Illuminate\Validation\Rule;

class PlaceOrderRequest extends BasketRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge(['name' => trim((string) $this->input('name')), 'phone' => Phone::normalize($this->input('phone')) ?: null]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $method = $this->input('method');

        return [
            ...parent::rules(),
            'payment' => ['required', Rule::enum(PaymentMethod::class), Rule::when($method === OrderMethod::Antar->value, 'in:qris')],
            'name' => ['required', 'string', 'min:2', 'max:40'],
            // Di meja, barista cukup memanggil nama. Untuk ambil dan antar, nomor dipakai bila ada masalah.
            'phone' => [Rule::requiredIf($method !== OrderMethod::Meja->value), 'nullable', 'regex:/^628\d{7,11}$/'],
            'address' => [Rule::requiredIf($method === OrderMethod::Antar->value), 'nullable', 'string', 'min:8', 'max:240'],
            'table' => ['nullable', 'string', 'max:24'],
            'tableName' => ['nullable', 'string', 'max:20'],
            'note' => ['nullable', 'string', 'max:200'],
            'total' => ['required', 'integer', 'min:0'],
            'group' => ['nullable', 'string', 'max:24'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [...parent::attributes(), 'name' => 'nama', 'phone' => 'nomor WhatsApp', 'address' => 'alamat', 'payment' => 'cara bayar', 'note' => 'catatan'];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'phone.regex' => 'Nomor WhatsApp belum benar. Contohnya 0812 3456 7890.',
            'phone.required' => 'Isi nomor WhatsApp supaya gerai bisa menghubungimu.',
            'name.required' => 'Isi nama yang akan dipanggil barista.',
            'address.required' => 'Isi alamat tujuan.',
            'address.min' => 'Alamatnya terlalu singkat untuk ditemukan kurir.',
        ];
    }
}
