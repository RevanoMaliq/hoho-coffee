<?php

namespace App\Console\Commands;

use App\Services\DemoOrders;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('toko:contoh-baru {--bila-lama : Hanya bila pesanan contohnya sudah basi}')]
#[Description('Membuat ulang pesanan contoh supaya tanggalnya mengikuti hari ini')]
class RefreshDemoOrders extends Command
{
    public function handle(DemoOrders $demo): int
    {
        if (! config('hoho.prototype')) {
            $this->error('Pesanan contoh hanya untuk prototipe. Website ini sudah berjalan sebagai situs resmi.');

            return self::FAILURE;
        }
        if ($this->option('bila-lama')) {
            $demo->keepFresh();

            return self::SUCCESS;
        }
        $demo->rebuild();
        $this->info('Pesanan contoh dibuat ulang mengikuti hari ini. Pesanan yang kamu buat sendiri tidak berubah.');

        return self::SUCCESS;
    }
}
