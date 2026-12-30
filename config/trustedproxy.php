<?php

/*
 * Isi bila website berada di belakang Cloudflare atau penyeimbang beban, supaya alamat IP pembeli
 * dan https terbaca benar. Contoh: TRUSTED_PROXIES=* atau daftar alamat yang dipisah koma.
 */
return ['proxies' => env('TRUSTED_PROXIES') ?: null];
