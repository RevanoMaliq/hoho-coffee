<?php

/*
 * Menu HOHO Coffee dari sumber publik.
 *
 * price_source:
 *   gofood-2023  salinan menu GoFood gerai Genteng, 26 April 2023 (carikulinerindonesia.com/11086005)
 *   ulasan       harga kira-kira yang disebut pengunjung atau media (Wanderlog, IDN Times 27 April 2026)
 *   perkiraan    menunya disebut di sumber publik, tetapi harganya tidak. Angkanya tebakan.
 *
 * Ukuran rasa [kopi, manis, susu, segar] 0 sampai 5 adalah perkiraan dari bahannya, bukan hasil mencicipi.
 * Menu bertanda favorit adalah yang disebut di ulasan pengunjung atau liputan, bukan data penjualan.
 */
$hot = ['suhu', 'ukuran', 'gula', 'es', 'tambahan'];
$cold = ['gula', 'es', 'tambahan'];
$rum = 'Memakai sirup rasa rum. Kandungannya menunggu kepastian dari gerai.';

return [
    'categories' => [
        'kopi' => 'Kopi', 'tanpa-kopi' => 'Susu dan cokelat', 'float' => 'Float', 'segar' => 'Teh dan soda', 'camilan' => 'Camilan',
    ],

    // [slug, nama, keterangan, pilihan ganda, pilihan: [nama, harga, efek, bawaan]]
    'groups' => [
        'suhu' => ['Suhu', null, false, [['Dingin', 0, null, true], ['Panas', 0, 'panas', false]]],
        'ukuran' => ['Ukuran', null, false, [['Reguler', 0, null, true], ['Besar', 5000, 'besar', false]]],
        'porsi' => ['Porsi', null, false, [['Kecil', 0, null, true], ['Besar', 13000, 'besar', false]]],
        'rasa-roti' => ['Rasa', null, false, [['Cokelat keju', 0, null, true], ['Sarikaya', 0, null, false], ['Selai kacang', 0, null, false]]],
        'gula' => ['Gula', null, false, [['Normal', 0, null, true], ['Sedikit', 0, 'gula-kurang', false], ['Tanpa gula', 0, 'gula-tanpa', false]]],
        'es' => ['Es', null, false, [['Normal', 0, null, true], ['Sedikit', 0, 'es-sedikit', false], ['Tanpa es', 0, 'es-tanpa', false]]],
        'tambahan' => ['Tambahan', 'Boleh lebih dari satu', true, [['Espresso', 5000, 'espresso', false], ['Es krim', 5000, 'es-krim', false], ['Cookies', 4000, 'cookies', false], ['Sirup', 2000, 'sirup', false]]],
    ],

    // slug => [nama, keterangan, harga, sumber harga, [kopi, manis, susu, segar], label, mengandung, pilihan, favorit, catatan]
    'products' => [
        'kopi' => [
            'americano' => ['Americano', 'Espresso hitam tanpa gula.', 13000, 'gofood-2023', [5, 0, 0, 2], ['kopi'], ['kopi'], ['suhu', 'ukuran', 'es', 'tambahan'], true],
            'aren-latte' => ['Aren Latte', 'Espresso, susu, dan gula aren.', 20000, 'gofood-2023', [3, 4, 3, 1], ['kopi'], ['kopi', 'susu'], $hot],
            'coffee-latte' => ['Coffee Latte', 'Espresso dan susu, tanpa rasa tambahan.', 18000, 'gofood-2023', [3, 2, 4, 1], ['kopi'], ['kopi', 'susu'], $hot],
            'spanish-latte' => ['Spanish Latte', 'Espresso dengan susu yang lebih manis dan kental.', 25000, 'perkiraan', [3, 4, 4, 1], ['kopi'], ['kopi', 'susu'], $hot, true],
            'coffee-mocha' => ['Coffee Mocha', 'Espresso, susu, dan cokelat.', 20000, 'gofood-2023', [3, 3, 3, 0], ['kopi', 'cokelat'], ['kopi', 'susu'], $hot],
            'pandan-latte' => ['Pandan Latte', 'Espresso, susu, dan sirup pandan.', 25000, 'gofood-2023', [3, 3, 4, 1], ['kopi'], ['kopi', 'susu'], $hot, true],
            'irish-latte' => ['Irish Latte', 'Espresso, susu, dan sirup rasa rum.', 25000, 'gofood-2023', [3, 4, 3, 1], ['kopi'], ['kopi', 'susu'], $hot, false, $rum],
            'copa-latte' => ['Copa Latte', 'Espresso, susu kelapa, dan sirup frambozen.', 25000, 'gofood-2023', [2, 4, 4, 2], ['kopi', 'buah'], ['kopi', 'kelapa'], $cold],
            'banana-espresso' => ['Banana Espresso', 'Espresso di atas susu pisang.', 25000, 'gofood-2023', [3, 4, 3, 1], ['kopi', 'buah'], ['kopi', 'susu'], $cold],
            'matcha-espresso' => ['Matcha Espresso', 'Matcha, susu, dan espresso dalam satu gelas.', 25000, 'gofood-2023', [3, 2, 3, 1], ['kopi', 'matcha'], ['kopi', 'susu', 'teh'], $cold],
        ],
        'tanpa-kopi' => [
            'matcha-milk' => ['Matcha Milk', 'Matcha dan susu.', 25000, 'gofood-2023', [0, 3, 4, 1], ['tanpa-kopi', 'matcha'], ['susu', 'teh'], $hot, true],
            'ice-chocolate' => ['Ice Chocolate', 'Cokelat dingin dengan susu.', 20000, 'gofood-2023', [0, 4, 4, 1], ['tanpa-kopi', 'cokelat'], ['susu'], $cold],
            'banana-milk' => ['Banana Milk', 'Susu pisang.', 25000, 'gofood-2023', [0, 4, 4, 1], ['tanpa-kopi', 'buah'], ['susu'], $cold],
            'white-berry' => ['White Berry', 'Cokelat putih, stroberi, dan taburan Biscoff.', 25000, 'gofood-2023', [0, 5, 4, 2], ['tanpa-kopi', 'cokelat', 'buah'], ['susu', 'gandum'], $cold],
            'black-tea-latte' => ['Black Tea Latte', 'Teh hitam dengan susu.', 20000, 'gofood-2023', [0, 3, 3, 1], ['tanpa-kopi', 'teh'], ['susu', 'teh'], $hot],
            'cendol-dawet' => ['Cendol Dawet', 'Cendol dengan gula aren.', 18000, 'gofood-2023', [0, 4, 3, 3], ['tanpa-kopi'], [], $cold],
        ],
        'float' => [
            'flotho' => ['FLOTHO', 'Float HOHO, minuman dengan es krim di atasnya.', 30000, 'ulasan', [2, 4, 4, 2], ['es-krim'], ['susu'], ['es', 'tambahan'], true, 'Isi lengkapnya menunggu daftar menu dari gerai.'],
            'orange-float' => ['HOHO Orange Float', 'Soda jeruk dengan es krim.', 28000, 'gofood-2023', [0, 4, 2, 5], ['tanpa-kopi', 'es-krim', 'buah', 'soda'], ['susu'], ['es', 'tambahan']],
            'oreo-rhum' => ['Oreo Rhum Fresh Milk', 'Susu segar, Oreo, dan sirup rasa rum.', 28000, 'gofood-2023', [0, 4, 5, 1], ['tanpa-kopi'], ['susu', 'gandum'], $cold, false, $rum],
            'regal-rhum' => ['Regal Rhum Fresh Milk', 'Susu segar, biskuit Regal, dan sirup rasa rum.', 28000, 'gofood-2023', [0, 4, 5, 1], ['tanpa-kopi'], ['susu', 'gandum'], $cold, false, $rum],
        ],
        'segar' => [
            'berry-lemonade' => ['Berry Lemonade', 'Stroberi dan soda lemon.', 25000, 'gofood-2023', [0, 3, 0, 5], ['tanpa-kopi', 'soda', 'buah'], [], $cold],
            'lemon-yakult' => ['Lemon Sparkling Yakult', 'Lemon, soda, dan Yakult.', 25000, 'gofood-2023', [0, 3, 1, 5], ['tanpa-kopi', 'soda', 'buah'], ['susu'], $cold],
            'lychee-yakult' => ['Lychee Sparkling Yakult', 'Leci, soda, dan Yakult.', 25000, 'gofood-2023', [0, 4, 1, 5], ['tanpa-kopi', 'soda', 'buah'], ['susu'], $cold],
            'lemon-tea' => ['Lemon Shaken Tea', 'Teh lemon yang dikocok dengan es.', 20000, 'gofood-2023', [0, 3, 0, 5], ['tanpa-kopi', 'teh', 'buah'], ['teh'], $cold],
            'lychee-tea' => ['Lychee Shaken Tea', 'Teh leci yang dikocok dengan es.', 20000, 'gofood-2023', [0, 4, 0, 4], ['tanpa-kopi', 'teh', 'buah'], ['teh'], $cold],
            'strawberry-tea' => ['Strawberry Tea', 'Teh dengan stroberi.', 20000, 'gofood-2023', [0, 3, 0, 4], ['tanpa-kopi', 'teh', 'buah'], ['teh'], $cold],
        ],
        'camilan' => [
            'suki-bowl' => ['Suki Bowl', 'Mangkuk suki hangat, ada porsi kecil dan besar.', 17000, 'gofood-2023', null, ['gurih'], [], ['porsi'], true],
            'siomay-mentai' => ['Siomay Mentai', 'Tiga siomay dengan saus mentai. Di menu GoFood tertulis halal.', 15000, 'gofood-2023', null, ['gurih'], [], [], true],
            'roti-panggang' => ['Roti Panggang', 'Pilih isi cokelat keju, sarikaya, atau selai kacang.', 13000, 'gofood-2023', null, ['manis'], ['gandum', 'susu', 'kacang'], ['rasa-roti']],
            'hotabak' => ['Hotabak', 'Gulungan mini renyah untuk teman minum.', 20000, 'ulasan', null, ['gurih'], [], [], true],
            'jasuke' => ['Jasuke', 'Jagung, susu, dan keju.', 15000, 'perkiraan', null, ['gurih', 'manis'], ['susu'], []],
            'japan-bowl' => ['Japan Bowl', 'Mangkuk bergaya Jepang.', 28000, 'perkiraan', null, ['gurih'], [], [], false, 'Isi lengkapnya menunggu daftar menu dari gerai.'],
            'platter' => ['Platter', 'Sepiring camilan untuk dimakan bersama.', 30000, 'ulasan', null, ['gurih'], [], [], false, 'Isi lengkapnya menunggu daftar menu dari gerai.'],
        ],
    ],

    // Kunci ilustrasi yang berbeda dari slug menunya.
    'art' => ['suki-bowl' => 'suki-s'],
];
