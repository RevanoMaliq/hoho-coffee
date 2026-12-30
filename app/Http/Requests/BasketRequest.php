<?php

namespace App\Http\Requests;

use App\Enums\OrderMethod;
use App\Models\Store;
use App\Support\Surabaya;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Isi keranjang yang dikirim ponsel, untuk dihitung maupun untuk dipesan. */
class BasketRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'store' => ['required', 'string', Rule::exists(Store::class, 'slug')->where('is_active', true)],
            'method' => ['required', Rule::enum(OrderMethod::class)],
            'items' => ['required', 'array', 'min:1', 'max:'.config('hoho.max_lines')],
            'items.*.product' => ['required', 'integer'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:'.config('hoho.max_quantity')],
            'items.*.options' => ['array', 'max:20'],
            'items.*.options.*' => ['integer'],
            'items.*.note' => ['nullable', 'string', 'max:120'],
            'items.*.person' => ['nullable', 'string', 'max:40'],
            'voucher' => ['nullable', 'string', 'max:20'],
            'reward' => ['boolean'],
            'area' => ['nullable', 'string', Rule::in(array_keys(Surabaya::AREAS))],
            'lat' => ['nullable', 'numeric', 'between:-8.5,-6'],
            'lng' => ['nullable', 'numeric', 'between:111,114'],
            'scheduledAt' => ['nullable', 'date_format:Y-m-d H:i'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['store' => 'gerai', 'method' => 'cara menerima', 'items' => 'isi keranjang', 'items.*.quantity' => 'jumlah', 'items.*.note' => 'catatan', 'area' => 'daerah'];
    }

    public function store(): Store
    {
        return Store::query()->active()->with('hours')->where('slug', $this->validated('store'))->firstOrFail();
    }

    /** @return array{area: string|null, lat: float|null, lng: float|null} */
    public function place(): array
    {
        return ['area' => $this->validated('area'), 'lat' => $this->validated('lat'), 'lng' => $this->validated('lng')];
    }
}
