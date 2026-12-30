<?php

/*
 * Pengaturan dasar website. Nilai yang boleh diubah pemilik lewat panel ada di
 * App\Support\Settings, sedangkan yang di sini hanya diubah oleh pengembang.
 */
return [

    // Selama true: keterangan "bukan situs resmi" tampil, mesin pencari ditolak,
    // pembayaran hanya simulasi, dan setiap pesanan ditandai sebagai contoh.
    'prototype' => (bool) env('TOKO_PROTOTIPE', true),

    // Kata sandi akun contoh. Hanya dipakai saat APP_ENV=local atau testing.
    'demo_password' => env('TOKO_SANDI_CONTOH', 'hoho2026'),

    // Penyedia pembayaran. "contoh" tidak pernah memindahkan uang dan hanya jalan di prototipe.
    'payment' => env('TOKO_PEMBAYARAN', 'contoh'),

    'instagram' => 'hohocoffee.id',

    // Panel mengeluarkan pengguna yang diam lebih lama dari ini, dalam menit.
    'panel_idle_minutes' => (int) env('TOKO_PANEL_DIAM', 480),

    // Batas supaya salah ketik tidak menjadi pesanan raksasa.
    'max_quantity' => 20,
    'max_lines' => 40,

];
