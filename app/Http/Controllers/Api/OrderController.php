<?php

namespace App\Http\Controllers\Api;

use App\Enums\OrderMethod;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Http\Requests\BasketRequest;
use App\Http\Requests\PlaceOrderRequest;
use App\Models\Feedback;
use App\Models\GroupMember;
use App\Models\GroupOrder;
use App\Models\Member;
use App\Models\Order;
use App\Models\Store;
use App\Models\StoreTable;
use App\Services\DemoBarista;
use App\Services\OrderFlow;
use App\Services\OrderPlacer;
use App\Services\OrderView;
use App\Services\Pricing;
use App\Services\Slots;
use App\Services\WaitTime;
use App\Support\Device;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    public function quote(BasketRequest $request, Pricing $pricing, WaitTime $wait, Device $device): JsonResponse
    {
        $scheduled = $request->validated('scheduledAt') ? CarbonImmutable::parse($request->validated('scheduledAt')) : null;
        $quote = $pricing->quote(
            $request->store(), OrderMethod::from($request->validated('method')), $request->validated('items'), $device->member(),
            $request->validated('voucher'), $request->boolean('reward'), $request->place(), $scheduled, $request->boolean('isGroup'),
        );

        return response()->json([...$quote->toArray(), 'wait' => $wait->forQuote($quote)]);
    }

    public function store(PlaceOrderRequest $request, OrderPlacer $placer, Pricing $pricing, Slots $slots, Device $device, OrderView $view): JsonResponse
    {
        $data = $request->validated();
        $store = $request->store();
        $method = OrderMethod::from($data['method']);
        $scheduled = isset($data['scheduledAt']) ? CarbonImmutable::parse($data['scheduledAt']) : null;
        $this->ensureOpen($store, $scheduled, $slots);
        $table = $method === OrderMethod::Meja ? $this->table($store, $data) : null;
        $group = isset($data['group']) ? $this->group($data['group'], $device) : null;

        $order = $placer->place(
            $store, $method, PaymentMethod::from($data['payment']),
            fn (?Member $member) => $pricing->quote($store, $method, $data['items'], $member, $data['voucher'] ?? null, $request->boolean('reward'), $request->place(), $scheduled, $group !== null),
            ['name' => $data['name'], 'phone' => $data['phone'] ?? null, 'note' => $data['note'] ?? null, 'address' => $data['address'] ?? null, 'area' => $data['area'] ?? null],
            $device->member(), $table, $scheduled, (int) $data['total'], $group,
        );

        return response()->json($view->forCustomer($order->load('items', 'store', 'feedback')), 201);
    }

    public function show(Order $order, OrderView $view, OrderFlow $flow, DemoBarista $barista): JsonResponse
    {
        $barista->work($order);
        $order->load('items', 'store', 'feedback');
        // Tanpa cron pun, pesanan yang lewat batas bayar tetap ditutup saat dibuka.
        if ($order->status === OrderStatus::MenungguBayar && $flow->payBefore($order)->isPast()) {
            $flow->cancel($order, reason: 'Tidak dibayar sampai batas waktu');
        }

        return response()->json($view->forCustomer($order));
    }

    /** Beberapa pesanan sekaligus, untuk daftar riwayat di ponsel. */
    public function index(Device $device, OrderView $view): JsonResponse
    {
        $member = $device->member();
        $orders = $member?->exists ? $member->orders()->with('items', 'store', 'feedback')->latest('id')->limit(20)->get() : collect();

        return response()->json(['orders' => $orders->map(fn (Order $order) => $view->forCustomer($order))->all()]);
    }

    /** Simulasi pembayaran. Hanya ada di prototipe, situs resmi menunggu kabar dari penyedia pembayaran. */
    public function payDemo(Order $order, OrderFlow $flow, OrderView $view): JsonResponse
    {
        abort_unless(config('hoho.prototype') && config('hoho.payment') === 'contoh', 404);
        $flow->pay($order);

        return response()->json($view->forCustomer($order->load('items', 'store', 'feedback')));
    }

    /** Simulasi waktu. Pesanan untuk nanti langsung masuk antrean tanpa menunggu jamnya. */
    public function dueDemo(Order $order, OrderFlow $flow, OrderView $view): JsonResponse
    {
        abort_unless(config('hoho.prototype') && $order->is_demo, 404);
        $flow->dueNow($order);

        return response()->json($view->forCustomer($order->load('items', 'store', 'feedback')));
    }

    public function cancel(Order $order, OrderFlow $flow, OrderView $view): JsonResponse
    {
        if (! $order->canBeCancelledByCustomer()) {
            throw ValidationException::withMessages(['status' => 'Pesanan ini sudah mulai diracik, jadi tidak bisa dibatalkan dari sini. Hubungi gerainya.']);
        }
        $flow->cancel($order, reason: 'Dibatalkan pembeli');

        return response()->json($view->forCustomer($order->load('items', 'store', 'feedback')));
    }

    public function feedback(Request $request, Order $order, OrderView $view): JsonResponse
    {
        $data = $request->validate([
            'score' => ['required', 'integer', 'between:1,3'],
            'tags' => ['array', 'max:6'],
            'tags.*' => [Rule::in(array_keys(Feedback::TAGS))],
            'message' => ['nullable', 'string', 'max:500'],
        ], attributes: ['score' => 'penilaian', 'message' => 'pesan']);
        if ($order->status !== OrderStatus::Selesai) {
            throw ValidationException::withMessages(['score' => 'Penilaian dibuka setelah pesanan selesai.']);
        }
        $order->feedback()->updateOrCreate([], [...$data, 'store_id' => $order->store_id]);

        return response()->json($view->forCustomer($order->load('items', 'store', 'feedback')));
    }

    private function ensureOpen(Store $store, ?CarbonImmutable $scheduled, Slots $slots): void
    {
        $problem = match (true) {
            $scheduled !== null => $slots->accepts($store, $scheduled) ? null : 'Waktu itu sudah tidak bisa dipilih. Pilih waktu lain.',
            $store->isPaused() => 'Gerai ini sedang menutup pesanan sebentar. Coba lagi pukul '.jam($store->paused_until).'.',
            ! $store->takesOrdersNow() => "{$store->name} sedang tutup. Pilih waktu saat gerai buka.",
            default => null,
        };
        if ($problem) {
            throw ValidationException::withMessages(['scheduledAt' => $problem]);
        }
    }

    /** @param array<string, mixed> $data */
    private function table(Store $store, array $data): ?StoreTable
    {
        $table = StoreTable::query()->where('store_id', $store->id)->where('is_active', true)
            ->when($data['table'] ?? null, fn ($q, $token) => $q->where('token', $token), fn ($q) => $q->where('name', $data['tableName'] ?? ''))->first();
        if (! $table) {
            throw ValidationException::withMessages(['table' => 'Pilih nomor mejamu dulu.']);
        }

        return $table;
    }

    private function group(string $token, Device $device): GroupOrder
    {
        $group = GroupOrder::query()->where('token', $token)->where('status', '!=', GroupOrder::DIPESAN)->first();
        $isHost = $group && GroupMember::query()->where('group_order_id', $group->id)->where('key_hash', $device->keyHash())->where('is_host', true)->exists();
        if (! $isHost) {
            throw ValidationException::withMessages(['group' => 'Hanya yang membuat pesan bareng ini yang bisa membayarnya.']);
        }

        return $group;
    }
}
