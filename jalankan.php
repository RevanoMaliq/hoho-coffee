<?php

/*
 * Menyiapkan lalu menjalankan website di komputer ini. Di Windows cukup klik dua kali jalankan.bat.
 *
 *   php jalankan.php            hanya bisa dibuka dari komputer ini
 *   php jalankan.php ponsel     bisa juga dibuka dari ponsel di Wi-Fi yang sama
 *   php jalankan.php ulang      mengembalikan semua data seperti saat pertama kali dipasang
 */

chdir(__DIR__);
$untukPonsel = in_array('ponsel', $argv, true);
$ulang = in_array('ulang', $argv, true);
$windows = PHP_OS_FAMILY === 'Windows';

function berhenti(string $pesan): never
{
    echo PHP_EOL.wordwrap($pesan, 78, PHP_EOL).PHP_EOL;
    exit(1);
}

/** Menjalankan perintah dengan keluaran langsung ke layar. Mengembalikan kode keluarnya. */
function jalankan(array $perintah, array $lingkungan = [], bool $diam = false): int
{
    $layar = $diam ? ['file', PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null', 'w'] : STDOUT;

    return proc_close(proc_open($perintah, [STDIN, $layar, $diam ? $layar : STDERR], $pipa, null, [...getenv(), ...$lingkungan]));
}

if (PHP_VERSION_ID < 80300) {
    berhenti('Website ini perlu PHP 8.3 atau yang lebih baru. Yang terpasang di sini PHP '.PHP_VERSION.'.');
}
if (! is_file('vendor/autoload.php')) {
    berhenti('Folder vendor belum ada. Jalankan dulu perintah: composer install');
}

// PHP yang baru dipasang di Windows belum menyalakan ekstensi yang diperlukan, jadi dinyalakan dari sini.
$php = [PHP_BINARY];
$perlu = ['mbstring', 'openssl', 'fileinfo', 'pdo_sqlite', 'zip'];
$mati = array_values(array_filter($perlu, fn (string $nama) => ! extension_loaded($nama)));
if ($mati) {
    $berkas = fn (string $folder, string $nama) => is_file($folder.($windows ? "/php_{$nama}.dll" : "/{$nama}.so"));
    foreach ([ini_get('extension_dir'), dirname(realpath(PHP_BINARY) ?: PHP_BINARY).'/ext'] as $folder) {
        if ($folder && $berkas($folder, end($mati))) {
            array_push($php, '-d', "extension_dir={$folder}");
            break;
        }
    }
    if (in_array('pdo_sqlite', $mati, true) && ! extension_loaded('pdo') && ! $windows) {
        array_push($php, '-d', 'extension=pdo');
    }
    foreach ($mati as $nama) {
        array_push($php, '-d', "extension={$nama}");
    }
    $periksa = 'exit(array_filter(["'.implode('","', $perlu).'"], fn ($e) => ! extension_loaded($e)) ? 1 : 0);';
    if (jalankan([...$php, '-r', $periksa], diam: true) !== 0) {
        berhenti('Ekstensi PHP ini belum menyala: '.implode(', ', $mati).'. Buka '.(php_ini_loaded_file() ?: 'php.ini').', hapus titik koma di depan baris extension yang sesuai, lalu coba lagi.');
    }
}
$artisan = [...$php, 'artisan'];

if (! is_file('.env')) {
    echo 'Membuat berkas pengaturan (.env).'.PHP_EOL;
    copy('.env.example', '.env');
    if (jalankan([...$artisan, 'key:generate', '--force'], diam: true) !== 0) {
        berhenti('Kunci aplikasi tidak bisa dibuat. Pastikan folder ini boleh ditulisi, misalnya bukan di dalam Program Files.');
    }
}

$sqlite = (bool) preg_match('/^DB_CONNECTION=sqlite\s*$/m', file_get_contents('.env'));
$basisData = __DIR__.'/database/database.sqlite';
if ($sqlite && ($ulang || ! is_file($basisData))) {
    // Disiapkan di berkas sementara, supaya jendela yang ditutup di tengah jalan tidak meninggalkan data setengah jadi.
    echo 'Menyiapkan gerai, menu, dan pesanan contoh. Hanya sekali, sekitar setengah menit.'.PHP_EOL;
    $sementara = __DIR__.'/database/sedang-disiapkan.sqlite';
    file_put_contents($sementara, '');
    if (jalankan([...$artisan, 'migrate:fresh', '--seed', '--force'], ['DB_DATABASE' => $sementara], diam: true) !== 0) {
        berhenti('Database tidak bisa disiapkan. Penyebabnya tertulis di storage/logs/laravel.log.');
    }
    if (is_file($basisData)) {
        unlink($basisData);
    }
    rename($sementara, $basisData);
} else {
    if (jalankan([...$artisan, 'migrate', '--force'], diam: true) !== 0) {
        berhenti('Database tidak bisa dibuka. Periksa bagian DB_ di berkas .env.');
    }
    jalankan([...$artisan, 'toko:contoh-baru', '--bila-lama'], diam: true);
}

// Porta 8000 sering sudah dipakai program lain, jadi dicari yang kosong.
$alamat = $untukPonsel ? '0.0.0.0' : '127.0.0.1';
$porta = null;
foreach (range(8000, 8020) as $calon) {
    $terpakai = @fsockopen('127.0.0.1', $calon, $kode, $pesan, 0.3);
    if ($terpakai) {
        fclose($terpakai);

        continue;
    }
    $porta = $calon;
    break;
}
$porta ?? berhenti('Porta 8000 sampai 8020 semuanya sedang dipakai program lain.');

$server = proc_open(
    [...$php, '-S', "{$alamat}:{$porta}", __DIR__.'/vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php'],
    [STDIN, ['file', __DIR__.'/storage/logs/server.log', 'w'], ['file', __DIR__.'/storage/logs/server.log', 'a']],
    $pipa, __DIR__.'/public', [...getenv(), 'APP_URL' => "http://127.0.0.1:{$porta}"],
);
$siap = false;
for ($i = 0; $i < 50 && ! $siap; $i++) {
    usleep(200_000);
    if ($sambungan = @fsockopen('127.0.0.1', $porta, $kode, $pesan, 0.5)) {
        fclose($sambungan);
        $siap = true;
    }
}
if (! $siap) {
    berhenti('Server tidak mau menyala. Penyebabnya tertulis di storage/logs/server.log.');
}

$url = "http://127.0.0.1:{$porta}";
if ($untukPonsel) {
    // Membuka soket UDP tidak mengirim apa pun, hanya menanyakan alamat komputer ini di jaringan.
    $soket = @stream_socket_client('udp://192.0.2.1:9');
    $lokal = $soket ? strtok((string) stream_socket_get_name($soket, false), ':') : gethostbyname((string) gethostname());
    // Dibuka lewat alamat jaringan juga di komputer ini, supaya kode QR meja dan pesan bareng bisa dipindai dari ponsel.
    $url = "http://{$lokal}:{$porta}";
}
preg_match('/^TOKO_SANDI_CONTOH=(.*)$/m', file_get_contents('.env'), $sandi);
echo PHP_EOL.'Website sudah menyala.'.PHP_EOL.PHP_EOL;
echo "  Untuk pembeli : {$url}".PHP_EOL;
echo "  Dua layar     : {$url}/demo".PHP_EOL;
echo "  Panel gerai   : {$url}/kelola".PHP_EOL;
echo '  Akun contoh   : pemilik@contoh.test, kata sandi '.trim($sandi[1] ?? 'hoho2026').PHP_EOL;
if ($untukPonsel) {
    echo PHP_EOL.'  Buka alamat yang sama dari ponsel di Wi-Fi yang sama.'.PHP_EOL;
    echo '  Kalau Windows bertanya soal firewall, pilih Izinkan.'.PHP_EOL;
}
echo PHP_EOL.'Biarkan jendela ini terbuka selama website dipakai. Tutup jendela ini untuk mematikannya.'.PHP_EOL;

if (! getenv('TOKO_TANPA_PERAMBAN')) {
    match (PHP_OS_FAMILY) {
        'Windows' => pclose(popen("start \"\" \"{$url}\"", 'r')),
        'Darwin' => exec('open '.escapeshellarg($url)),
        default => exec('command -v xdg-open >/dev/null && xdg-open '.escapeshellarg($url).' >/dev/null 2>&1 &'),
    };
}
exit(proc_close($server) === 0 ? 0 : 1);
