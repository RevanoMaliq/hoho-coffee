<?php

namespace App\Http\Controllers\Kelola;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Announcement;
use App\Models\Store;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AnnouncementController extends Controller
{
    public function index(): View
    {
        return view('kelola.pengumuman', [
            'announcements' => Announcement::query()->with('store')->orderByDesc('ends_on')->orderByDesc('id')->limit(50)->get(), 'stores' => Store::query()->active()->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $announcement = Announcement::create($this->validated($request));
        ActivityLog::record('gerai.pengumuman', "Menambah pengumuman: {$announcement->message}", $announcement);

        return back()->with('kabar', 'Pengumuman disimpan.');
    }

    public function update(Request $request, Announcement $announcement): RedirectResponse
    {
        $announcement->update($this->validated($request));
        ActivityLog::record('gerai.pengumuman', "Mengubah pengumuman: {$announcement->message}", $announcement);

        return back()->with('kabar', 'Pengumuman disimpan.');
    }

    public function destroy(Announcement $announcement): RedirectResponse
    {
        $announcement->delete();
        ActivityLog::record('gerai.pengumuman', "Menghapus pengumuman: {$announcement->message}");

        return back()->with('kabar', 'Pengumuman dihapus.');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'pesan' => ['required', 'string', 'max:160'], 'gerai' => ['nullable', 'integer', 'exists:stores,id'],
            'mulai' => ['required', 'date_format:Y-m-d'], 'sampai' => ['required', 'date_format:Y-m-d', 'after_or_equal:mulai'],
        ], [], ['pesan' => 'isi pengumuman', 'mulai' => 'tanggal mulai', 'sampai' => 'tanggal terakhir']);

        return ['message' => $data['pesan'], 'store_id' => $data['gerai'] ?? null, 'starts_on' => $data['mulai'], 'ends_on' => $data['sampai'], 'is_active' => $request->boolean('aktif')];
    }
}
