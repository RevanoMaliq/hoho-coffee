<?php

namespace App\Services\Payments;

use App\Models\Order;

/**
 * Penyedia pembayaran QRIS. Untuk situs resmi, buat satu kelas lagi yang memakai penyedia pilihan pemilik,
 * daftarkan di AppServiceProvider, lalu isi TOKO_PEMBAYARAN di .env.
 */
interface PaymentGateway
{
    /**
     * Isi kode QR yang dibayar pembeli.
     *
     * @return array{payload: string, isDemo: bool}
     */
    public function qrFor(Order $order): array;
}
