<?php

namespace App\Http\Controllers\Kelola;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProductRequest;
use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\OptionGroup;
use App\Models\Product;
use App\Support\WriteTransaction;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ProductController extends Controller
{
    private const FILTERS = ['belum-pasti' => 'Harga belum dipastikan', 'favorit' => 'Favorit', 'sembunyi' => 'Disembunyikan'];

    public function index(Request $request): View
    {
        $filters = $request->validate(['saring' => ['nullable', 'in:'.implode(',', array_keys(self::FILTERS))]]);
        $products = Product::query()->with('category')
            ->when($filters['saring'] ?? null, fn ($q, $filter) => match ($filter) {
                'belum-pasti' => $q->where('price_source', '!=', 'gerai'), 'favorit' => $q->where('is_favorite', true), default => $q->where('is_active', false),
            })->orderBy('sort')->orderBy('id')->get();

        return view('kelola.menu.daftar', [
            'groups' => Category::query()->orderBy('sort')->get()->map(fn (Category $c) => [$c, $products->where('category_id', $c->id)])->filter(fn ($group) => $group[1]->isNotEmpty()),
            'count' => $products->count(), 'filters' => $filters, 'choices' => self::FILTERS,
        ]);
    }

    /** Menyimpan banyak harga sekaligus. Yang berubah, atau semuanya bila dicentang, dianggap sudah dipastikan gerai. */
    public function prices(Request $request): RedirectResponse
    {
        $request->merge(['harga' => array_map(fn ($price) => preg_replace('/\D/', '', is_string($price) ? $price : ''), (array) $request->input('harga'))]);
        $data = $request->validate(['harga' => ['required', 'array', 'max:500'], 'harga.*' => ['required', 'integer', 'between:500,2000000']], attributes: ['harga.*' => 'harga']);
        $changed = 0;
        WriteTransaction::run(function () use ($data, $request, &$changed) {
            foreach (Product::query()->findMany(array_keys($data['harga'])) as $product) {
                $old = $product->price;
                $product->price = (int) $data['harga'][$product->id];
                if ($product->isDirty('price')) {
                    $changed++;
                    ActivityLog::record('menu.harga', "{$product->name}: ".rupiah($old).' menjadi '.rupiah($product->price), $product, ['dari' => $old, 'ke' => $product->price]);
                }
                if ($product->isDirty('price') || $request->boolean('pasti')) {
                    $product->price_source = 'gerai';
                }
                $product->save();
            }
        });

        return back()->with('kabar', match (true) {
            $changed > 0 => "{$changed} harga diperbarui dan langsung tampil di website.",
            $request->boolean('pasti') => 'Semua harga di daftar ini ditandai sudah benar.',
            default => 'Tidak ada harga yang berubah.',
        });
    }

    public function create(): View
    {
        return $this->form(new Product(['is_active' => true, 'kind' => 'minuman', 'price_source' => 'gerai', 'taste' => ['kopi' => 3, 'manis' => 3, 'susu' => 3, 'segar' => 1]]));
    }

    public function store(ProductRequest $request): RedirectResponse
    {
        $product = new Product([...$request->product(), 'sort' => (int) Product::query()->max('sort') + 1]);
        $product->price_source ??= 'perkiraan';
        $product->slug = $this->uniqueSlug($product->name);
        $this->savePhoto($request, $product);
        $product->save();
        $product->optionGroups()->sync($request->validated('pilihan', []));
        ActivityLog::record('menu.tambah', "Menambah {$product->name}", $product);

        return redirect()->route('kelola.menu.index')->with('kabar', "{$product->name} masuk ke menu.");
    }

    public function edit(Product $product): View
    {
        return $this->form($product->load('optionGroups'));
    }

    public function update(ProductRequest $request, Product $product): RedirectResponse
    {
        $values = $request->product();
        // Tanpa centang "sudah dipastikan", asal harga yang lama dipertahankan.
        $values['price_source'] ??= $product->price_source === 'gerai' ? 'perkiraan' : $product->price_source;
        $product->fill($values);
        $this->savePhoto($request, $product);
        $changes = collect($product->getDirty())->except('search_text')->keys()->all();
        $product->save();
        $product->optionGroups()->sync($request->validated('pilihan', []));
        ActivityLog::record('menu.ubah', "Mengubah {$product->name}", $product, $changes ? ['kolom' => $changes] : null);

        return redirect()->route('kelola.menu.index')->with('kabar', "{$product->name} sudah disimpan.");
    }

    public function destroy(Product $product): RedirectResponse
    {
        $product->delete();
        ActivityLog::record('menu.hapus', "Menghapus {$product->name}", $product);

        return redirect()->route('kelola.menu.index')->with('kabar', "{$product->name} dihapus dari menu. Pesanan lama tidak berubah.");
    }

    private function form(Product $product): View
    {
        return view('kelola.menu.formulir', ['product' => $product, 'categories' => Category::query()->orderBy('sort')->get(), 'groups' => OptionGroup::query()->with('options')->orderBy('sort')->get()]);
    }

    private function savePhoto(ProductRequest $request, Product $product): void
    {
        $old = $product->photo_path;
        if ($request->hasFile('foto')) {
            $product->photo_path = $request->file('foto')->store('menu', 'unggahan');
        } elseif ($request->boolean('hapus_foto')) {
            $product->photo_path = null;
        }
        if ($old && $old !== $product->photo_path) {
            Storage::disk('unggahan')->delete($old);
        }
    }

    /** "tambah" sudah dipakai alamat formulir menu baru. */
    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'menu';
        $slug = $base;
        for ($i = 2; $slug === 'tambah' || Product::withTrashed()->where('slug', $slug)->exists(); $i++) {
            $slug = "{$base}-{$i}";
        }

        return $slug;
    }
}
