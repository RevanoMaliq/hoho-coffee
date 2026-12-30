<?php

namespace App\Http\Controllers\Kelola;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Option;
use App\Models\OptionGroup;
use App\Support\WriteTransaction;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Pilihan saat meracik: suhu, gula, es, tambahan, dan seterusnya. */
class OptionController extends Controller
{
    public function index(): View
    {
        return view('kelola.menu.pilihan', ['groups' => OptionGroup::query()->with('options')->withCount('products')->orderBy('sort')->orderBy('id')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        return $this->save($request, new OptionGroup(['sort' => (int) OptionGroup::query()->max('sort') + 1]));
    }

    public function update(Request $request, OptionGroup $group): RedirectResponse
    {
        return $this->save($request, $group);
    }

    public function destroy(OptionGroup $group): RedirectResponse
    {
        $group->delete();
        ActivityLog::record('menu.pilihan', "Menghapus pilihan {$group->name}");

        return back()->with('kabar', "Pilihan {$group->name} dihapus. Pesanan lama tidak berubah.");
    }

    private function save(Request $request, OptionGroup $group): RedirectResponse
    {
        $request->merge(['isi' => array_filter((array) $request->input('isi'), fn ($row) => is_array($row) && trim((string) ($row['nama'] ?? '')) !== '')]);
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:40', Rule::unique('option_groups', 'name')->ignore($group)],
            'petunjuk' => ['nullable', 'string', 'max:80'],
            'isi' => ['required', 'array', 'max:20'],
            'isi.*.nama' => ['required', 'string', 'max:40'],
            'isi.*.harga' => ['nullable', 'regex:/^[\d.]+$/', 'max:9'],
            'isi.*.pengaruh' => ['nullable', Rule::in(array_keys(Option::EFFECTS))],
            'isi.*.aktif' => ['nullable', 'boolean'],
            'bawaan' => ['nullable', 'string', 'max:20'],
        ], ['isi.required' => 'Isi paling sedikit satu pilihan.', 'isi.*.harga.regex' => 'Harga tambahan hanya berisi angka.'], ['nama' => 'nama kelompok', 'isi.*.nama' => 'nama pilihan', 'isi.*.harga' => 'harga tambahan']);

        $multiple = $request->boolean('banyak');
        $active = array_filter($data['isi'], fn ($row) => ! empty($row['aktif']));
        $default = isset($active[$data['bawaan'] ?? '']) ? $data['bawaan'] : array_key_first($active);
        if (! $multiple && $default === null) {
            throw ValidationException::withMessages(['isi' => 'Paling sedikit satu pilihan harus aktif.']);
        }

        $isNew = ! $group->exists;
        WriteTransaction::run(function () use ($group, $data, $multiple, $default, $isNew) {
            if ($isNew) {
                $group->slug = $this->uniqueSlug($data['nama']);
            }
            $group->fill(['name' => $data['nama'], 'hint' => $data['petunjuk'] ?? null, 'is_multiple' => $multiple])->save();
            $kept = [];
            foreach (array_keys($data['isi']) as $sort => $key) {
                $row = $data['isi'][$key];
                $option = $group->options()->findOrNew(is_numeric($key) ? (int) $key : 0);
                $option->fill([
                    'name' => $row['nama'], 'price' => (int) preg_replace('/\D/', '', (string) ($row['harga'] ?? '')), 'effect' => ($row['pengaruh'] ?? null) ?: null,
                    'is_active' => ! empty($row['aktif']), 'is_default' => ! $multiple && (string) $key === (string) $default, 'sort' => $sort,
                ]);
                $group->options()->save($option);
                $kept[] = $option->id;
            }
            $group->options()->whereKeyNot($kept)->delete();
        });
        ActivityLog::record('menu.pilihan', ($isNew ? 'Menambah' : 'Mengubah')." pilihan {$group->name}", $group);

        return redirect()->route('kelola.pilihan.index')->with('kabar', "Pilihan {$group->name} disimpan.");
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'pilihan';
        $slug = $base;
        for ($i = 2; OptionGroup::query()->where('slug', $slug)->exists(); $i++) {
            $slug = "{$base}-{$i}";
        }

        return $slug;
    }
}
