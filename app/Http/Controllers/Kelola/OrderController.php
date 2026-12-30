<?php

namespace App\Http\Controllers\Kelola;

use App\Enums\OrderMethod;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Order;
use App\Services\Board;
use App\Support\Panel;
use App\Support\Phone;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    private const TABS = ['berjalan' => 'Berjalan', 'selesai' => 'Selesai', 'batal' => 'Dibatalkan', 'kembali' => 'Perlu dikembalikan', 'semua' => 'Semua'];

    public function index(Request $request, Panel $panel): View
    {
        $filters = $request->validate([
            'tampil' => ['nullable', Rule::in(array_keys(self::TABS))], 'tanggal' => ['nullable', 'date_format:Y-m-d'],
            'cara' => ['nullable', Rule::enum(OrderMethod::class)], 'cari' => ['nullable', 'string', 'max:60'],
        ]);
        $tab = $filters['tampil'] ?? 'berjalan';
        $scoped = fn () => Order::query()->visibleTo($panel->user(), $panel->storeId())
            ->when($filters['tanggal'] ?? null, fn ($q, $date) => $q->where('day', $date))
            ->when($filters['cara'] ?? null, fn ($q, $method) => $q->where('method', $method));
        $within = fn ($q, string $tab) => match ($tab) {
            'berjalan' => $q->open(), 'selesai' => $q->where('status', OrderStatus::Selesai), 'batal' => $q->where('status', OrderStatus::Batal),
            'kembali' => $q->where('payment_status', PaymentStatus::PerluDikembalikan), default => $q,
        };
        $counts = collect(['berjalan', 'kembali'])->mapWithKeys(fn (string $name) => [$name => $within($scoped(), $name)->count()]);

        return view('kelola.pesanan.daftar', [
            'orders' => $this->search($within($scoped(), $tab), $filters['cari'] ?? null)->with('store', 'items')->orderBy('id', $tab === 'berjalan' ? 'asc' : 'desc')->paginate(30)->withQueryString(),
            'tabs' => self::TABS, 'tab' => $tab, 'filters' => $filters, 'counts' => $counts,
        ]);
    }

    public function show(Order $order): View
    {
        Gate::authorize('view', $order);

        return view('kelola.pesanan.lihat', ['order' => $order->load('store', 'items', 'events.user', 'user', 'member', 'feedback')]);
    }

    public function print(Request $request, Order $order): View
    {
        Gate::authorize('view', $order);

        return view('kelola.pesanan.cetak', ['order' => $order->load('store', 'items', 'user'), 'cups' => $request->query('isi') === 'gelas']);
    }

    public function act(Request $request, Order $order, Board $board): RedirectResponse
    {
        Gate::authorize('update', $order);
        $data = $request->validate([
            'aksi' => ['required', Rule::in(array_diff(Board::ACTIONS, ['item']))],
            'alasan' => [Rule::requiredIf($request->input('aksi') === 'batal'), 'nullable', 'string', 'max:160'],
        ], attributes: ['alasan' => 'alasan pembatalan']);
        $board->act($order, $data['aksi'], $request->user(), ['reason' => $data['alasan'] ?? null]);

        return back()->with('kabar', "{$order->label()}: {$order->status->label()}.");
    }

    /** Uang pesanan yang batal sudah dikirim balik ke pembeli. */
    public function refunded(Order $order): RedirectResponse
    {
        Gate::authorize('update', $order);
        abort_unless($order->payment_status === PaymentStatus::PerluDikembalikan, 409);
        $order->update(['payment_status' => PaymentStatus::Dikembalikan]);
        ActivityLog::record('pesanan.kembali', "{$order->label()}: ".rupiah($order->total).' sudah dikembalikan', $order);

        return back()->with('kabar', 'Pengembalian '.rupiah($order->total).' dicatat.');
    }

    /** Mencari "T-042", "42", nama, atau nomor telepon. */
    private function search($query, ?string $text)
    {
        $text = trim((string) $text);
        if ($text === '') {
            return $query;
        }
        $digits = preg_replace('/\D/', '', $text);

        return $query->where(function ($q) use ($text, $digits) {
            $q->where('customer_name', 'like', "%{$text}%");
            if ($digits !== '' && strlen($digits) <= 3) {
                $q->orWhere('number', (int) $digits);
            }
            if (strlen($digits) >= 4) {
                $q->orWhere('customer_phone', 'like', '%'.preg_replace('/^62/', '', Phone::normalize($digits)).'%');
            }
        });
    }
}
