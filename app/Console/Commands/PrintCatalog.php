<?php

namespace App\Console\Commands;

use App\Services\Catalog;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('toko:katalog')]
#[Description('Mencetak gerai, menu, dan voucher sebagai JSON. Dipakai scripts/pratinjau.mjs')]
class PrintCatalog extends Command
{
    public function handle(Catalog $catalog): int
    {
        $this->output->write($catalog->json());

        return self::SUCCESS;
    }
}
