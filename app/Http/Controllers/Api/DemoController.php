<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\Board;
use App\Services\DemoBarista;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Layar barista untuk halaman /demo. Hanya memuat pesanan yang tokennya dipegang pengunjung itu sendiri,
 * jadi orang lain tidak pernah terlihat. Mati begitu prototipe menjadi situs resmi.
 */
class DemoController extends Controller
{
    public function __construct(private readonly Board $board)
    {
        abort_unless(config('hoho.prototype'), 404);
    }

    public function board(Request $request, DemoBarista $barista): JsonResponse
    {
        $data = $request->validate(['tokens' => ['present', 'array', 'max:30'], 'tokens.*' => ['string', 'size:40']]);
        $orders = Order::query()->with('items', 'store')->whereIn('token', $data['tokens'])->open()->orderBy('id')->get();
        $orders->each(fn (Order $order) => $barista->rest("pesanan-{$order->id}"));

        return response()->json($this->board->payload($orders));
    }

    public function act(Request $request, Order $order): JsonResponse
    {
        $data = $request->validate(['action' => ['required', Rule::in(['maju', 'mundur', 'bayar', 'item'])], 'item' => ['nullable', 'integer']]);
        $this->board->act($order, $data['action'], data: $data);

        return response()->json(['ok' => true]);
    }
}
