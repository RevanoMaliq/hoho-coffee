<?php

namespace App\Http\Controllers\Kelola;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Order;
use App\Models\Product;
use App\Models\Store;
use App\Services\Board;
use App\Services\DemoOrders;
use App\Support\Panel;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class BoardController extends Controller
{
    public function __construct(private readonly Board $board, private readonly Panel $panel) {}

    public function show(DemoOrders $demo): View
    {
        $demo->keepFresh();

        return view('kelola.papan', ['store' => $this->store(), 'photos' => Product::query()->whereNotNull('photo_path')->get()->map(fn (Product $p) => ['id' => $p->id, 'photo' => $p->photoUrl()])]);
    }

    public function data(): JsonResponse
    {
        return response()->json($this->board->forStore($this->store()->load('hours')));
    }

    public function act(Request $request, Order $order): JsonResponse
    {
        Gate::authorize('update', $order);
        $data = $request->validate(
            ['action' => ['required', Rule::in(Board::ACTIONS)], 'item' => ['nullable', 'integer'], 'reason' => ['nullable', 'string', 'max:160']],
            attributes: ['reason' => 'alasan'],
        );
        $this->board->act($order, $data['action'], $request->user(), $data);

        return response()->json(['ok' => true]);
    }

    /** Menutup pesanan sebentar saat gerai terlalu ramai. Terbuka lagi sendiri. */
    public function pause(Request $request): JsonResponse
    {
        $minutes = (int) $request->validate(['minutes' => ['required', 'integer', Rule::in([0, 15, 30, 60])]])['minutes'];
        $store = $this->store();
        $store->update(['paused_until' => $minutes ? now()->addMinutes($minutes) : null]);
        ActivityLog::record('gerai.jeda', $minutes ? "{$store->name} menutup pesanan {$minutes} menit" : "{$store->name} menerima pesanan lagi", $store);

        return response()->json(['ok' => true]);
    }

    /** Mengisi papan dengan antrean buatan, supaya bisa dicoba tanpa memesan dulu. */
    public function fill(DemoOrders $demo): JsonResponse
    {
        abort_unless(config('hoho.prototype'), 404);
        $demo->queue($this->store()->load('hours'));

        return response()->json(['ok' => true]);
    }

    private function store(): Store
    {
        return $this->panel->singleStore() ?? abort(404, 'Akun ini belum terhubung ke gerai mana pun.');
    }
}
