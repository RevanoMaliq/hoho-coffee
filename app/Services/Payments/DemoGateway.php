<?php

namespace App\Services\Payments;

use App\Models\Order;

/** QR contoh. Isinya kalimat biasa, jadi aplikasi bank mana pun akan menolaknya dan tidak ada uang yang berpindah. */
class DemoGateway implements PaymentGateway
{
    public function qrFor(Order $order): array
    {
        return ['payload' => 'CONTOH, BUKAN PEMBAYARAN. Prototipe pemesanan '.$order->label().' sebesar '.rupiah($order->total), 'isDemo' => true];
    }
}
