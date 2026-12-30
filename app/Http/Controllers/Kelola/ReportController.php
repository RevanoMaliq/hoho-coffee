<?php

namespace App\Http\Controllers\Kelola;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Order;
use App\Models\OrderItem;
use App\Services\SalesReport;
use App\Support\ExcelFile;
use App\Support\Panel;
use App\Support\Period;
use App\Support\Phone;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ReportController extends Controller
{
    public function __construct(private readonly SalesReport $report, private readonly Panel $panel) {}

    public function index(Request $request): View
    {
        $period = Period::fromRequest($request);
        $storeId = $this->panel->storeId();

        return view('kelola.laporan', [
            'period' => $period, 'presets' => Period::presets(), 'totals' => $this->report->totals($period, $storeId), 'before' => $this->report->totals($period->previous(), $storeId),
            'chart' => $this->report->bars($this->report->daily($period, $storeId)), 'week' => $this->report->week($period, $storeId),
            'products' => $this->report->products($period, $storeId, 10), 'options' => $this->report->options($period, $storeId), 'pairs' => $this->report->pairs($period, $storeId),
            'stores' => $storeId ? collect() : $this->report->byStore($period), 'methods' => $this->report->byMethod($period, $storeId), 'channels' => $this->report->byChannel($period, $storeId),
            'customers' => $this->report->customers($period, $storeId), 'minutes' => $this->report->minutesToReady($period, $storeId), 'commission' => $this->report->commission($period, $storeId),
        ]);
    }

    public function export(Request $request): Response
    {
        $period = Period::fromRequest($request);
        $rows = $this->report->orders($period, $this->panel->storeId())->with('store', 'items')->orderBy('id')->lazy()->map(fn (Order $o) => [
            $o->label(), $o->created_at, $o->store->name, Order::CHANNELS[$o->channel] ?? $o->channel, $o->method->label(), $o->status->label(), $o->customer_name, Phone::display($o->customer_phone),
            $o->items->map(fn (OrderItem $i) => "{$i->quantity}x {$i->name}".($i->optionText() ? " ({$i->optionText()})" : ''))->implode('; '),
            $o->item_count, $o->subtotal, $o->reward_discount + $o->voucher_discount, $o->voucher_code, $o->delivery_fee, $o->total, $o->payment_method->label(), $o->payment_status->label(), $o->is_demo ? 'Contoh' : '',
        ]);
        $file = ExcelFile::make('Pesanan', [
            'Nomor', 'Waktu', 'Gerai', 'Asal', 'Cara', 'Status', 'Nama', 'WhatsApp', 'Isi pesanan', 'Jumlah', 'Harga menu (Rp)', 'Potongan (Rp)', 'Voucher', 'Ongkir (Rp)', 'Total (Rp)', 'Cara bayar', 'Pembayaran', 'Data',
        ], $rows, [9, 17, 13, 10, 14, 12, 18, 16, 60, 9, 15, 14, 14, 12, 13, 15, 17, 9]);
        ActivityLog::record('laporan.unduh', 'Mengunduh laporan '.$period->text());

        return response($file, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="pesanan-hoho-'.$period->from->format('Ymd').'-'.$period->to->format('Ymd').'.xlsx"',
        ]);
    }
}
