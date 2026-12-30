<?php

namespace App\Http\Controllers\Kelola;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Member;
use App\Services\Insights;
use App\Support\ExcelFile;
use App\Support\Phone;
use App\Support\Settings;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** Pemilik kartu setia. Data ini milik gerai, tidak ada di aplikasi pesan antar. */
class CustomerController extends Controller
{
    public const FILTERS = ['semua' => 'Semua', 'baru' => 'Baru', 'setia' => 'Paling sering', 'lama' => 'Lama tidak datang', 'hadiah' => 'Punya minuman gratis'];

    public function index(Request $request, Settings $settings): View
    {
        [$filter, $search] = $this->filters($request);

        return view('kelola.pelanggan', [
            'members' => $this->query($filter, $search)->paginate(30)->withQueryString(), 'filter' => $filter, 'search' => $search, 'choices' => self::FILTERS,
            'counts' => collect(array_keys(self::FILTERS))->mapWithKeys(fn (string $name) => [$name => $this->query($name)->count()]), 'size' => $settings->int('card_windows'),
        ]);
    }

    public function export(Request $request): Response
    {
        [$filter, $search] = $this->filters($request);
        $rows = $this->query($filter, $search)->lazy()->map(fn (Member $m) => [
            $m->name, Phone::display($m->phone), $m->visits, $m->drinks, (int) $m->spent, $m->last_day ? CarbonImmutable::parse($m->last_day) : null, $m->windows, $m->rewards, $m->is_demo ? 'Contoh' : '',
        ]);
        $file = ExcelFile::make('Pelanggan', ['Nama', 'WhatsApp', 'Kunjungan', 'Minuman', 'Total belanja (Rp)', 'Terakhir datang', 'Lampu menyala', 'Minuman gratis', 'Data'], $rows, [22, 17, 11, 11, 18, 16, 16, 15, 10]);
        ActivityLog::record('pelanggan.unduh', 'Mengunduh daftar pelanggan');

        return response($file, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'Content-Disposition' => 'attachment; filename="pelanggan-hoho-'.now()->format('Ymd').'.xlsx"',
        ]);
    }

    /** @return array{0: string, 1: string} */
    private function filters(Request $request): array
    {
        $data = $request->validate(['saring' => ['nullable', 'in:'.implode(',', array_keys(self::FILTERS))], 'cari' => ['nullable', 'string', 'max:60']]);

        return [$data['saring'] ?? 'semua', trim($data['cari'] ?? '')];
    }

    /** @return Builder<Member> */
    private function query(string $filter, string $search = ''): Builder
    {
        $done = fn ($q) => $q->where('status', OrderStatus::Selesai);
        $query = match ($filter) {
            'lama' => Insights::awayMembers(),
            'baru' => Member::query()->where('created_at', '>=', now()->subDays(14)),
            'hadiah' => Member::query()->where('rewards', '>', 0),
            'setia' => Member::query()->whereHas('orders', $done, '>=', 5),
            default => Member::query(),
        };
        if ($search !== '') {
            $digits = preg_replace('/\D/', '', $search);
            $query->where(fn ($q) => $q->where('name', 'like', "%{$search}%")
                ->when(strlen($digits) >= 4, fn ($q) => $q->orWhere('phone', 'like', '%'.preg_replace('/^62/', '', Phone::normalize($digits)).'%')));
        }

        return $query->withCount(['orders as visits' => $done])->withSum(['orders as spent' => $done], 'subtotal')->withMax(['orders as last_day' => $done], 'day')
            ->orderByDesc($filter === 'setia' ? 'visits' : 'last_day')->orderByDesc('id');
    }
}
