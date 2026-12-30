<?php

/* Voucher contoh untuk menunjukkan cara kerjanya. HOHO Coffee belum pernah mengumumkan promo ini. */
return [
    ['code' => 'KENALAN', 'name' => 'Pesanan pertama', 'description' => 'Belanja mulai Rp30.000, potongan sampai Rp10.000.', 'kind' => 'persen', 'amount' => 20, 'max_discount' => 10000, 'min_subtotal' => 30000, 'is_first_order' => true, 'per_member' => 1],
    ['code' => 'SOREADEM', 'name' => 'Teman macet sore', 'description' => 'Pukul 14.00 sampai 17.00, belanja mulai Rp25.000.', 'kind' => 'nominal', 'amount' => 5000, 'min_subtotal' => 25000, 'from_time' => '14:00', 'to_time' => '17:00', 'per_member' => null],
    ['code' => 'BARENGAN', 'name' => 'Pesan bareng', 'description' => 'Mulai 4 minuman, potongan sampai Rp25.000.', 'kind' => 'persen', 'amount' => 10, 'max_discount' => 25000, 'min_drinks' => 4, 'is_group' => true, 'per_member' => null],
    ['code' => 'ANTARGRATIS', 'name' => 'Potongan ongkir', 'description' => 'Untuk pesanan diantar, belanja mulai Rp50.000.', 'kind' => 'ongkir', 'amount' => 8000, 'min_subtotal' => 50000, 'methods' => ['antar'], 'per_member' => 2],
];
