<?php

namespace App\Services;

use App\Models\Store;
use App\Support\Settings;
use Carbon\CarbonImmutable;

/** Waktu yang bisa dipilih untuk pesanan terjadwal. */
class Slots
{
    public function __construct(private readonly Settings $settings) {}

    /** Paling cepat setengah jam dari sekarang dan seperempat jam setelah buka, paling lambat seperempat jam sebelum tutup. */
    public function accepts(Store $store, CarbonImmutable $at): bool
    {
        $now = CarbonImmutable::now();
        $step = max(5, $this->settings->int('slot_minutes'));
        $shift = $store->shiftAt($at);

        return $shift !== null
            && $at->gte($now->addMinutes(20))
            && $at->gte($shift[0]->addMinutes(15))
            && $at->lte($shift[1]->subMinutes(15))
            && $at->second === 0 && $at->minute % $step === 0
            && $shift[0]->startOfDay()->lte($now->startOfDay()->addDays($this->settings->int('days_ahead')));
    }
}
