<?php

/*
 * Menyiapkan website ini di server Windows yang diakses lewat Cloudflare Tunnel. Dipanggil oleh pasang.ps1.
 *
 *   php pasang.php siapkan alamat.contoh.id    membuat .env, database, dan akun panel, lalu memilih porta yang kosong
 *   php pasang.php periksa                     memastikan website sudah menjawab
 *
 * Aman dijalankan ulang: kunci, database, akun, dan foto yang sudah ada tidak diganti.
 */

chdir(__DIR__);

const PERLU = ['mbstring', 'openssl', 'fileinfo', 'pdo_sqlite', 'zip'];
const AKUN = 'pemilik@contoh.test';

function berhenti(string $pesan): never
{
    echo PHP_EOL.'BERHENTI: '.$pesan.PHP_EOL;
    exit(1);
}

/** Menjalankan perintah dan mengembalikan [kode keluar, keluaran]. */
function jalankan(array $perintah): array
{
    $proses = proc_open($perintah, [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['redirect', 1]], $pipa);
    fclose($pipa[0]);
    $keluaran = stream_get_contents($pipa[1]);
    fclose($pipa[1]);

    return [proc_close($proses), trim($keluaran)];
}

/** Pilihan -d untuk ekstensi yang belum menyala, supaya php.ini yang dipakai web lain tidak perlu diubah. */
function pilihanPhp(): array
{
    $pilihan = [];
    $mati = array_values(array_filter(PERLU, fn (string $nama) => ! extension_loaded($nama)));
    if ($mati) {
        $folder = dirname(PHP_BINARY).DIRECTORY_SEPARATOR.'ext';
        if (is_dir($folder)) {
            array_push($pilihan, '-d', "extension_dir={$folder}");
        }
        foreach ($mati as $nama) {
            array_push($pilihan, '-d', "extension={$nama}");
        }
        $periksa = 'exit(array_filter(explode(chr(44), $argv[1]), fn ($e) => ! extension_loaded($e)) ? 1 : 0);';
        if (jalankan([PHP_BINARY, ...$pilihan, '-r', $periksa, '--', implode(',', PERLU)])[0] !== 0) {
            berhenti('Ekstensi PHP ini tidak bisa dinyalakan: '.implode(', ', $mati).'. php.ini tidak saya ubah.');
        }
    }

    // Foto menu boleh sampai 6 MB.
    return [...$pilihan, '-d', 'upload_max_filesize=8M', '-d', 'post_max_size=10M'];
}

function aturEnv(array $nilai): void
{
    $isi = file_get_contents('.env');
    foreach ($nilai as $nama => $n) {
        $baris = "{$nama}={$n}";
        $isi = preg_match("/^{$nama}=.*$/m", $isi)
            ? preg_replace_callback("/^{$nama}=[^\r\n]*/m", fn () => $baris, $isi)
            : rtrim($isi).PHP_EOL.$baris.PHP_EOL;
    }
    file_put_contents('.env', $isi);
}

function bacaEnv(string $nama): string
{
    return preg_match("/^{$nama}=([^\r\n]*)/m", (string) @file_get_contents('.env'), $m) ? trim($m[1]) : '';
}

function portaKosong(int $porta): bool
{
    if ($s = @fsockopen('127.0.0.1', $porta, $kode, $pesan, 0.5)) {
        fclose($s);

        return false;
    }
    $s = @stream_socket_server("tcp://127.0.0.1:{$porta}", $kode, $pesan);
    if (! $s) {
        return false;
    }
    fclose($s);

    return true;
}

if (PHP_VERSION_ID < 80300) {
    berhenti('Website ini perlu PHP 8.3. Yang dipakai sekarang PHP '.PHP_VERSION.'.');
}

if (($argv[1] ?? '') === 'periksa') {
    $porta = bacaEnv('TOKO_PORTA');
    $buka = fn (string $jalur) => (string) @file_get_contents("http://127.0.0.1:{$porta}{$jalur}", false, stream_context_create(['http' => ['timeout' => 20, 'ignore_errors' => true]]));
    for ($i = 0; $i < 30; $i++) {
        if ($s = @fsockopen('127.0.0.1', (int) $porta, $kode, $pesan, 1)) {
            fclose($s);
            break;
        }
        sleep(1);
    }
    if (! str_contains($buka('/'), 'HOHO Coffee (prototipe)')) {
        berhenti('Website belum menjawab di porta '.$porta.'. Penyebabnya mungkin tertulis di storage\logs.');
    }
    if (! str_contains($buka('/api/awal'), 'tunjungan')) {
        berhenti('Halaman depan terbuka, tetapi menunya belum terbaca dari database.');
    }
    if (str_contains($buka('/kelola/masuk'), 'data-sandi')) {
        berhenti('Tombol akun contoh masih tampil di halaman masuk. Jangan sambungkan ke internet dulu.');
    }
    exit(0);
}

if (($argv[1] ?? '') !== 'siapkan') {
    berhenti('Jalankan lewat pasang.ps1.');
}
$alamat = strtolower(preg_replace('#^https?://|/.*$#i', '', trim($argv[2] ?? '')));
if (! preg_match('/^[a-z0-9-]+(\.[a-z0-9-]+)+$/', $alamat)) {
    berhenti("Alamat website belum benar: {$alamat}");
}

$php = [PHP_BINARY, ...pilihanPhp()];
$artisan = function (string $gagal, string ...$perintah) use ($php): string {
    [$kode, $keluaran] = jalankan([...$php, 'artisan', ...$perintah, '--no-interaction', '--no-ansi']);
    if ($kode !== 0) {
        berhenti($gagal.PHP_EOL.PHP_EOL.mb_strimwidth($keluaran, 0, 1500, '...'));
    }

    return $keluaran;
};

echo '  Mengatur .env'.PHP_EOL;
if (! is_file('.env')) {
    copy('.env.example', '.env');
}
$porta = (int) bacaEnv('TOKO_PORTA');
if (! $porta || ! portaKosong($porta)) {
    $porta = 0;
    foreach (range(3001, 3040) as $calon) {
        if (portaKosong($calon)) {
            $porta = $calon;
            break;
        }
    }
    $porta ?: berhenti('Porta 3001 sampai 3040 semuanya sedang dipakai program lain.');
}
aturEnv([
    'APP_ENV' => 'production', 'APP_DEBUG' => 'false', 'APP_URL' => "https://{$alamat}",
    'TOKO_PROTOTIPE' => 'true', 'TOKO_PEMBAYARAN' => 'contoh', 'TOKO_SANDI_CONTOH' => bin2hex(random_bytes(12)), 'TOKO_PORTA' => $porta,
    'SESSION_SECURE_COOKIE' => 'true', 'TRUSTED_PROXIES' => '127.0.0.1',
    'LOG_STACK' => 'daily', 'LOG_LEVEL' => 'warning',
]);
$artisan('Pengaturan lama tidak bisa dibersihkan.', 'optimize:clear');
if (bacaEnv('APP_KEY') === '') {
    $artisan('Kunci aplikasi tidak bisa dibuat.', 'key:generate', '--force');
}

$basisData = 'database/database.sqlite';
if (! is_file($basisData)) {
    echo '  Mengisi gerai, menu, dan pesanan contoh'.PHP_EOL;
    // Disiapkan di berkas sementara, supaya pemasangan yang terputus tidak meninggalkan data setengah jadi.
    $sementara = __DIR__.'/database/sedang-disiapkan.sqlite';
    file_put_contents($sementara, '');
    putenv("DB_DATABASE={$sementara}");
    $artisan('Database tidak bisa disiapkan.', 'migrate:fresh', '--seed', '--force');
    $artisan('Pesanan contoh tidak bisa dibuat.', 'toko:contoh-baru');
    putenv('DB_DATABASE');
    rename($sementara, $basisData);
} else {
    echo '  Memperbarui database yang sudah ada'.PHP_EOL;
    $artisan('Database tidak bisa diperbarui.', 'migrate', '--force');
}

// Kalau database ini pernah dibuat oleh jalankan.bat, akun contohnya memakai kata sandi yang tertulis di README. Akun itu ditutup.
$pdo = new PDO('sqlite:'.__DIR__.'/'.$basisData);
$pengguna = $pdo->query('select id, email, password from users where is_active = 1')->fetchAll(PDO::FETCH_ASSOC);
$bocor = array_filter($pengguna, fn (array $u) => password_verify('hoho2026', $u['password']));
foreach ($bocor as $u) {
    $pdo->prepare('update users set is_active = 0 where id = ?')->execute([$u['id']]);
}
if (count($pengguna) === count($bocor)) {
    echo '  Membuat akun panel'.PHP_EOL;
    $keluaran = $artisan('Akun panel tidak bisa dibuat.', 'toko:akun', AKUN, '--nama=Pemilik');
    file_put_contents('AKUN-PANEL.txt', str_replace("\n", "\r\n", "Akun panel HOHO Coffee\n\n".str_replace("\r", '', $keluaran)."\n\nSetelah kata sandinya diganti, file ini boleh dihapus.\n"));
}
$pdo = null;

echo '  Menyiapkan supaya halamannya cepat'.PHP_EOL;
$artisan('Halaman tidak bisa disiapkan.', 'optimize');

file_put_contents('storage/server.json', json_encode([
    'porta' => $porta,
    'argumen' => implode(' ', array_map(fn (string $a) => preg_match('/\s/', $a) ? "\"{$a}\"" : $a, [
        ...array_slice($php, 1), '-S', "127.0.0.1:{$porta}",
        implode(DIRECTORY_SEPARATOR, [__DIR__, 'vendor', 'laravel', 'framework', 'src', 'Illuminate', 'Foundation', 'resources', 'server.php']),
    ])),
], JSON_UNESCAPED_SLASHES));
