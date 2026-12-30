<?php

namespace App\Http\Controllers\Kelola;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Store;
use App\Services\DemoOrders;
use App\Services\Insights;
use App\Services\SalesReport;
use App\Services\WaitTime;
use App\Support\Panel;
use App\Support\Period;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;

class DashboardController extends Controller
{
    /** Pemilik melihat angka. Barista langsung dibawa ke papan, karena itu pekerjaannya. */
    public function __invoke(Panel $panel, SalesReport $report, Insights $insights, WaitTime $wait, DemoOrders $demo): View|RedirectResponse
    {
        if (! Gate::allows('lihat-laporan')) {
            return redirect()->route('kelola.papan');
        }
        $demo->keepFresh();
        $storeId = $panel->storeId();
        $month = Period::last(28);

        return view('kelola.ringkasan', [
            'today' => $report->today($storeId), 'stores' => $this->stores($panel, $report, $wait), 'insights' => $insights->for($storeId),
            'chart' => $report->bars($report->daily(Period::last(14), $storeId)), 'week' => $report->week($month, $storeId),
            'products' => $report->products($month, $storeId, 6), 'commission' => $report->commission($month, $storeId), 'customers' => $report->customers($month, $storeId),
        ]);
    }

    public function chooseStore(Request $request, Panel $panel): RedirectResponse
    {
        abort_unless($panel->user()->role->seesAllStores(), 403);
        $data = $request->validate(['gerai' => ['nullable', 'integer', 'exists:stores,id'], 'ke' => ['nullable', 'in:papan']]);
        $panel->choose(isset($data['gerai']) ? (int) $data['gerai'] : null);

        return isset($data['ke']) ? redirect()->route('kelola.papan') : back();
    }

    /** Dibaca berkala oleh panel untuk memberi tahu pesanan baru. */
    public function pulse(Panel $panel): JsonResponse
    {
        return response()->json($panel->pulse());
    }

    /** @return Collection<int, array{store: Store, queue: int, wait: array{0: int, 1: int}, sales: int, orders: int, running: bool}> */
    private function stores(Panel $panel, SalesReport $report, WaitTime $wait): Collection
    {
        $queue = Order::query()->inQueue()->toBase()->selectRaw('store_id, count(*) as jumlah')->groupBy('store_id')->pluck('jumlah', 'store_id');

        return $panel->stores()->where('is_active', true)->when($panel->storeId(), fn ($stores, $id) => $stores->where('id', $id))->values()
            ->each(fn (Store $store) => $store->loadMissing('hours'))
            ->map(function (Store $store) use ($queue, $report, $wait) {
                $today = $report->today($store->id);

                return ['store' => $store, 'queue' => (int) ($queue[$store->id] ?? 0), 'wait' => $wait->range($wait->drinksAhead($store), 1, false, $store->bar_count), 'sales' => $today['sales'], 'orders' => $today['orders'], 'running' => $today['running']];
            });
    }
}
