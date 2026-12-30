<?php

namespace App\Http\Controllers\Kelola;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Category;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CategoryController extends Controller
{
    public function index(): View
    {
        return view('kelola.menu.kategori', ['categories' => Category::query()->withCount('products')->orderBy('sort')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $category = Category::create([...$this->validated($request), 'slug' => $this->uniqueSlug($request->string('nama'))]);
        ActivityLog::record('menu.kategori', "Menambah kategori {$category->name}", $category);

        return back()->with('kabar', "Kategori {$category->name} ditambahkan.");
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $category->update($this->validated($request, $category));
        ActivityLog::record('menu.kategori', "Mengubah kategori {$category->name}", $category);

        return back()->with('kabar', "Kategori {$category->name} disimpan.");
    }

    public function destroy(Category $category): RedirectResponse
    {
        if ($count = $category->products()->withTrashed()->count()) {
            return back()->withErrors(['kategori' => "Kategori {$category->name} masih dipakai {$count} menu, termasuk yang sudah dihapus. Pindahkan menunya dulu."]);
        }
        $category->delete();
        ActivityLog::record('menu.kategori', "Menghapus kategori {$category->name}");

        return back()->with('kabar', "Kategori {$category->name} dihapus.");
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?Category $category = null): array
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:40', Rule::unique('categories', 'name')->ignore($category)], 'urutan' => ['nullable', 'integer', 'between:0,999'],
        ]);

        return ['name' => $data['nama'], 'sort' => $data['urutan'] ?? $category?->sort ?? (int) Category::query()->max('sort') + 1];
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'kategori';
        $slug = $base;
        for ($i = 2; Category::query()->where('slug', $slug)->exists(); $i++) {
            $slug = "{$base}-{$i}";
        }

        return $slug;
    }
}
