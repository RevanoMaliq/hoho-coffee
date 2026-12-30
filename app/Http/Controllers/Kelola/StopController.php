<?php

namespace App\Http\Controllers\Kelola;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductStop;
use App\Models\Store;
use App\Support\Panel;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Menu yang sedang habis di satu gerai. Hilang dari website saat itu juga. */
class StopController extends Controller
{
    public const STATES = ['ada' => 'Ada', 'hari-ini' => 'Habis hari ini', 'lama' => 'Habis lama'];

    public function index(Panel $panel): View
    {
        $store = $panel->singleStore() ?? abort(404, 'Akun ini belum terhubung ke gerai mana pun.');

        return view('kelola.habis', [
            'store' => $store, 'stops' => ProductStop::query()->current()->where('store_id', $store->id)->get()->keyBy('product_id'),
            'categories' => Category::query()->with(['products' => fn ($q) => $q->active()])->orderBy('sort')->get()->filter(fn (Category $c) => $c->products->isNotEmpty()),
        ]);
    }

    public function update(Request $request, Product $product, Panel $panel): JsonResponse|RedirectResponse
    {
        $data = $request->validate(['gerai' => ['required', 'integer', 'exists:stores,id'], 'keadaan' => ['required', Rule::in(array_keys(self::STATES))]]);
        abort_unless($panel->user()->canAccessStore((int) $data['gerai']), 403);
        $store = Store::query()->with('hours')->findOrFail($data['gerai']);
        if ($data['keadaan'] === 'ada') {
            $product->stops()->where('store_id', $store->id)->delete();
        } else {
            // "Hari ini" berarti sampai gerai tutup, termasuk bila tutupnya lewat tengah malam.
            $until = $data['keadaan'] === 'hari-ini' ? ($store->shiftAt(now())[1] ?? now()->endOfDay()) : null;
            $product->stops()->updateOrCreate(['store_id' => $store->id], ['until' => $until]);
        }
        $text = "{$product->name} di {$store->name}: ".mb_strtolower(self::STATES[$data['keadaan']]);
        ActivityLog::record('menu.habis', $text, $product);

        return $request->expectsJson() ? response()->json(['keadaan' => $data['keadaan']]) : back()->with('kabar', "{$text}.");
    }
}
