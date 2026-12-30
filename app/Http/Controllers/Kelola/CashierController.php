<?php

namespace App\Http\Controllers\Kelola;

use App\Enums\OrderMethod;
use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Models\Member;
use App\Models\StoreTable;
use App\Services\Catalog;
use App\Services\OrderFlow;
use App\Services\OrderPlacer;
use App\Services\Pricing;
use App\Support\Panel;
use App\Support\Phone;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Pesanan yang diucapkan di kasir. Masuk ke papan yang sama, jadi perkiraan tunggu di website tetap benar. */
class CashierController extends Controller
{
    public function show(Panel $panel, Catalog $catalog): View
    {
        $store = $panel->singleStore() ?? abort(404, 'Akun ini belum terhubung ke gerai mana pun.');

        return view('kelola.kasir', [
            'store' => $store, 'catalog' => json_encode($catalog->payload(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'tables' => $store->tables()->where('is_active', true)->pluck('name'),
        ]);
    }

    public function store(Request $request, Panel $panel, OrderPlacer $placer, OrderFlow $flow, Pricing $pricing): JsonResponse
    {
        $store = $panel->singleStore() ?? abort(404);
        $request->merge(['name' => trim((string) $request->input('name')), 'phone' => Phone::normalize($request->input('phone')) ?: null]);
        $data = $request->validate([
            'items' => ['required', 'array', 'min:1', 'max:'.config('hoho.max_lines')],
            'items.*.product' => ['required', 'integer'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:'.config('hoho.max_quantity')],
            'items.*.options' => ['array', 'max:20'], 'items.*.options.*' => ['integer'],
            'items.*.note' => ['nullable', 'string', 'max:120'],
            'method' => ['required', Rule::in([OrderMethod::Ambil->value, OrderMethod::Meja->value])],
            'table' => ['nullable', 'string', 'max:20'],
            'name' => ['nullable', 'string', 'max:40'],
            'phone' => ['nullable', 'regex:/^628\d{7,11}$/'],
            'total' => ['required', 'integer', 'min:0'],
        ], ['phone.regex' => 'Nomor WhatsApp belum benar. Contohnya 0812 3456 7890.', 'items.required' => 'Pilih paling sedikit satu menu.'], ['name' => 'nama', 'table' => 'meja']);

        $method = OrderMethod::from($data['method']);
        $table = $method === OrderMethod::Meja ? StoreTable::query()->where('store_id', $store->id)->where('name', $data['table'] ?? '')->first() : null;
        // Nomor yang sudah punya kartu ikut mendapat lampu, walau pesannya di kasir.
        $member = isset($data['phone']) ? Member::query()->where('phone', $data['phone'])->latest('id')->first() : null;
        $order = $placer->place(
            $store, $method, PaymentMethod::Kasir, fn (?Member $member) => $pricing->quote($store, $method, $data['items'], $member),
            ['name' => $data['name'] ?: ($member?->name ?? 'Tamu'), 'phone' => $data['phone'] ?? null], $member, $table, expectedTotal: (int) $data['total'], by: $request->user(),
        );
        $flow->pay($order, $request->user());

        return response()->json(['token' => $order->token, 'label' => $order->label(), 'total' => $order->total, 'print' => route('kelola.pesanan.cetak', $order), 'member' => $member?->name], 201);
    }
}
