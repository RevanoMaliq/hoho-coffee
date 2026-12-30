<?php

namespace App\Support;

use App\Models\Member;
use Illuminate\Http\Request;

/**
 * Ponsel pembeli. Kuncinya angka acak 256 bit yang dibuat di ponsel dan dikirim di header X-Perangkat,
 * jadi kartu setia dan riwayat pesanan bisa dipakai tanpa mendaftar.
 */
class Device
{
    private ?Member $member = null;

    public function __construct(private readonly Request $request) {}

    public function keyHash(): ?string
    {
        $key = (string) $this->request->header('X-Perangkat');

        return preg_match('/^[a-f0-9]{64}$/', $key) ? Member::hashKey($key) : null;
    }

    /** Pemilik kartu, atau kartu kosong yang belum disimpan. Null bila ponselnya tidak mengirim kunci. */
    public function member(): ?Member
    {
        $hash = $this->keyHash();

        return $hash === null ? null : $this->member ??= Member::query()->firstWhere('key_hash', $hash) ?? new Member(['key_hash' => $hash]);
    }
}
