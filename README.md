# Website HOHO Coffee

Satu website untuk tiga keperluan: halaman depan yang mengenalkan kedainya, web pemesanan untuk pembeli, dan panel untuk gerai. Dibuat dengan Laravel 13 dan React 19.

**Ini prototipe independen, bukan website resmi HOHO Coffee.** Tujuannya menunjukkan kepada pemilik seperti apa websitenya nanti. Warnanya mengikuti gambar profil HOHO di Linktree. Logo dan foto belum dipakai karena menunggu izin, jadi semua gambarnya dibuat sendiri dengan komputer. Setiap pesanan ditandai sebagai contoh dan pembayarannya simulasi.

## Menjalankan di Windows

1. Klik kanan file zip, pilih **Extract All**, dan simpan di folder biasa, misalnya `Dokumen`. Jangan di `Program Files`.
2. Klik dua kali **`jalankan.bat`**.
3. Peramban terbuka sendiri. Pertama kali perlu sekitar setengah menit untuk menyiapkan data.

Kalau PHP 8.3 belum ada, `jalankan.bat` menawarkan untuk memasangnya lewat winget bawaan Windows. PHP dari Laragon, Laravel Herd, dan XAMPP juga dikenali. Composer dan Node tidak diperlukan, karena semua pustakanya sudah ada di dalam zip.

Untuk mencobanya dari ponsel di Wi-Fi yang sama, klik dua kali **`jalankan-untuk-ponsel.bat`**. Kode QR meja dan pesan bareng juga bisa dipindai dengan cara ini. Pemasangan ke layar utama, notifikasi, dan tombol lokasi baru tersedia setelah website memakai https.

Di macOS atau Linux, jalankan `php jalankan.php`.

### Akun contoh

Panel ada di `/kelola`. Kata sandi semuanya `hoho2026`, dan halaman masuknya punya tombol untuk mengisinya.

| Email | Peran | Yang bisa dibuka |
| --- | --- | --- |
| `pemilik@contoh.test` | Pemilik | Semuanya |
| `admin@contoh.test` | Admin | Semua gerai, menu, voucher, dan laporan, tanpa pengguna dan aturan |
| `tunjungan@contoh.test` | Petugas | Pesanan, kasir, dan menu habis di Tunjungan |
| `g-walk@contoh.test`, `ptc@contoh.test` | Petugas | Sama, untuk gerainya masing-masing |

### Mengembalikan data seperti semula

Buka terminal di folder ini, lalu jalankan `jalankan.bat ulang`. Semua perubahan yang dibuat di panel hilang.

Pesanan contoh mengikuti tanggal hari ini dan disegarkan setiap kali website dijalankan di hari yang berbeda. Pesanan yang Anda buat sendiri tidak dihapus.

## Yang ada di dalamnya

**Halaman depan** (`/`), untuk mengenalkan kedainya:

- Gambar gerai Tunjungan yang cahayanya mengikuti jam sekarang. Pengunjung bisa menggeser jamnya dari pagi sampai malam
- Minuman yang bisa diracik langsung di halaman depan, lalu dipesan dengan pilihan yang sama
- Suasana gerai, camilan, cara pesan, kartu setia, dan tiga gerai dengan jam buka yang sedang berlaku
- Jumlah gerai, jam buka, fasilitas, dan harganya mengikuti data di panel

**Untuk pembeli** (`/pesan`), tanpa mendaftar dan tanpa memasang aplikasi:

- Alur pesan seperti Fore: ambil, antar, atau di meja, lalu gerai terdekat, menu, racikan, voucher, QRIS, dan nomor antrean
- Gambar minuman yang berubah mengikuti suhu, ukuran, es, dan tambahan, beserta ukuran rasanya
- "Bingung pilih?" yang mencarikan minuman dari tiga geseran rasa
- Status pesanan berupa gelas yang terisi sampai siap, lengkap dengan perkiraan waktu dari panjang antrean
- Pesan untuk nanti atau besok, voucher, dan tombol pesan lagi
- Pesan bareng: satu tautan, semua memilih dari ponselnya sendiri, tagihannya terbagi per orang
- Kode QR di meja, jadi nomor mejanya langsung terisi
- Kartu setia berupa lampu gantung: satu minuman menyalakan satu lampu, delapan lampu satu minuman gratis
- Tetap bisa dibuka saat sinyalnya hilang, dan bisa dipasang ke layar utama ponsel

**Untuk gerai**, di `/kelola`:

- Papan barista dengan bunyi pesanan baru, minuman sejenis yang bisa diracik sekaligus, dan tombol jeda
- Kasir untuk pembeli yang datang langsung, yang bisa ikut menyalakan kartu setia
- Menu habis per gerai dengan satu ketukan
- Menu, harga, pilihan racikan, kategori, foto, voucher, dan pengumuman
- Gerai, jam buka, hari libur, meja, dan lembar kode QR siap cetak
- Laporan penjualan dengan unduhan Excel, jam ramai, pelanggan, dan pendapat pembeli
- Pengguna dengan tiga peran, aturan pemesanan, dan riwayat perubahan

Halaman `/demo` menampilkan ponsel pembeli dan layar barista berdampingan. Ini yang paling enak dipakai saat presentasi.

## Barista tiruan

Selama `TOKO_PROTOTIPE=true`, pesanan contoh berjalan sendiri sampai selesai, supaya orang yang mencoba sendirian tetap melihat gelasnya terisi. Begitu papan barista atau halaman `/demo` dibuka, tiruannya berhenti dan pesanan hanya bergerak kalau tombolnya ditekan.

## Data: mana yang fakta, asumsi, dan contoh

| Data | Status | Asal |
| --- | --- | --- |
| Nama, kalimat "HOme away from HOme", tiga gerai, nomor WhatsApp | Fakta dari sumber publik | [linktr.ee/hohocoffee_](https://linktr.ee/hohocoffee_) |
| Jam buka Tunjungan dan G-Walk, nilai 4,8 | Fakta, dibaca dari salinan Google Maps pada 29 Desember 2026 | Restaurant Guru dan Wanderlog |
| Dua lantai, area luar, komik, permainan, dan kisaran harga 2026 | Fakta dari liputan | IDN Times, 27 April 2026 |
| 27 menu dan harganya | Fakta lama, harga April 2023 | [Salinan menu GoFood](https://carikulinerindonesia.com/11086005/hoho-coffee-genteng) |
| FLOTHO, Hotabak, Spanish Latte, Jasuke, Japan Bowl, Platter | Namanya fakta, harganya kira-kira | Wanderlog, Jawa Pos, IDN Times |
| Jam buka PTC, titik peta G-Walk dan PTC, jumlah meja | Asumsi, perlu dipastikan | Usulan pembuat website |
| Pilihan suhu, ukuran, gula, es, dan ukuran rasa | Asumsi | Usulan pembuat website |
| Kartu setia, voucher, ongkir, dan perkiraan waktu | Usulan, bisa diubah di panel | Usulan pembuat website |
| Pesanan, pelanggan, laporan, dan akun | Contoh buatan | Dibuat otomatis, ditandai "Contoh" |
| Warna hijau sage dan putih | Fakta | Gambar profil di [linktr.ee/hohocoffee_](https://linktr.ee/hohocoffee_) |
| Semua gambar | Gambar 3D, bukan foto produk | Dibuat dengan Blender untuk prototipe ini. Bentuk gerainya mengikuti foto di IDN Times |

Yang perlu ditanyakan ke pemilik: harga dan menu terbaru, jam buka PTC, kandungan sirup rasa rum, aturan kartu setia, siapa yang mengantar, jumlah meja, serta izin memakai logo dan foto. Daftar lengkapnya ada di halaman `/catatan`.

## Sebelum menjadi situs resmi

1. Dapatkan persetujuan tertulis dari pemilik, termasuk untuk nama, logo, dan foto.
2. Pastikan data di daftar pertanyaan di atas, lalu perbarui lewat panel.
3. Pilih penyedia QRIS, lalu buat kelasnya mengikuti `app/Services/Payments/PaymentGateway.php` dan isi `TOKO_PEMBAYARAN`.
4. Buat akun pemilik: `php artisan toko:akun`
5. Hapus pesanan, pelanggan, dan akun contoh: `php artisan toko:hapus-contoh`
6. Ubah `TOKO_PROTOTIPE=false` di `.env`. Keterangan prototipe, simulasi pembayaran, halaman `/demo`, dan barista tiruan ikut mati, dan mesin pencari diizinkan masuk.
7. Ganti tanda sementara di `resources/app/art/Mark.tsx`, `resources/views/components/tanda.blade.php`, `public/favicon.svg`, dan `public/ikon` dengan logo asli.
8. Unggah foto menu asli lewat panel. Menu yang sudah punya foto otomatis tidak memakai gambar 3D lagi.
9. Gambar gerai dan suasana di `public/gambar/3d` boleh tetap dipakai, atau diganti foto asli dengan nama berkas yang sama.

## Memasang di hosting

Kebutuhan: PHP 8.3 atau lebih baru dengan ekstensi mbstring, openssl, fileinfo, zip, dan pdo_mysql (atau pdo_sqlite), serta MySQL 8, MariaDB 10.6, atau SQLite.

1. Unggah semua file, lalu arahkan domain ke folder `public`.
2. Salin `.env.example` menjadi `.env`, lalu ubah:

   ```ini
   APP_ENV=production
   APP_URL=https://alamat-website
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_DATABASE=nama_database
   DB_USERNAME=pengguna
   DB_PASSWORD=kata_sandi
   SESSION_SECURE_COOKIE=true
   ```

3. Jalankan:

   ```bash
   php artisan key:generate
   php artisan migrate --seed --force   # gerai dan menu, tanpa akun dan pesanan contoh
   php artisan toko:akun
   php artisan optimize
   ```

4. Pastikan `storage`, `bootstrap/cache`, dan `public/unggahan` bisa ditulisi.
5. Tambahkan cron `* * * * * php /lokasi/artisan schedule:run` untuk menutup pesanan yang tidak dibayar.
6. Kalau memakai Cloudflare atau penyeimbang beban, isi `TRUSTED_PROXIES=*`.

`public/.htaccess` sudah mengatur pemampatan dan penyimpanan di peramban untuk Apache dan LiteSpeed. Di Nginx, aktifkan `gzip` dan beri `Cache-Control` setahun untuk `/build/assets`.

Cadangkan database dan folder `public/unggahan` secara teratur.

## Memasang di server Windows

Cabang `server` berisi kode yang sama dengan `main`, ditambah `vendor`, `public/build`, dan skrip pemasangan. Server tidak perlu Composer, Node, atau perubahan di Apache dan php.ini.

Pertama kali, atau setiap ada pembaruan:

```powershell
cd C:\laragon\www\hoho-coffee
git pull
powershell -ExecutionPolicy Bypass -File C:\laragon\www\hoho-coffee\pasang.ps1
```

`git pull` dijalankan di Terminal Laragon, `pasang.ps1` di PowerShell (Admin). Skripnya memilih porta kosong mulai 3001, menyiapkan `.env` dan database, lalu menyalakan website lewat Task Scheduler bernama `HohoCoffee`. Kata sandi sementara panel ditulis di `AKUN-PANEL.txt`. Data yang sudah ada tidak diganti.

## Perintah

| Perintah | Kegunaan |
| --- | --- |
| `php artisan toko:akun email@gerai.com` | Membuat akun pemilik, atau kata sandi baru bila emailnya sudah ada |
| `php artisan toko:hapus-contoh` | Menghapus pesanan, pelanggan, dan akun contoh |
| `php artisan toko:contoh-baru` | Membuat ulang pesanan contoh mengikuti tanggal hari ini |
| `npm run pratinjau` | Membuat pratinjau satu berkas di `storage/pratinjau/index.html` |
| `npm run pratinjau -- https://contoh.id/hoho/` | Sama, ditambah gambar kartu tautan untuk WhatsApp (`bagikan.jpg`, taruh di sebelahnya) |

## Mengubah kode

| Folder | Isi |
| --- | --- |
| `resources/app` | Halaman depan dan aplikasi pembeli. `lib/pricing.ts` menghitung harga, `lib/day.ts` mengatur cahaya gerai menurut jam |
| `public/gambar/3d` | Gambar 3D. Daftarnya di `resources/app/art/gambar.json` |
| `resources/views/kelola`, `resources/kelola` | Tampilan dan skrip panel |
| `app/Services` | Aturan harga, voucher, waktu tunggu, perjalanan pesanan, kartu setia, dan laporan |
| `app/Http/Controllers/Api` | Yang dipanggil aplikasi pembeli |
| `app/Http/Controllers/Kelola` | Halaman panel |
| `database/data` | Gerai, menu, dan voucher dari sumber publik |
| `routes` | `web.php` untuk pembeli, `api.php` untuk aplikasi, `kelola.php` untuk panel |

Setelah mengubah tampilan, jalankan `npm install` sekali lalu `npm run build`.

Uji otomatis: `composer install` lalu `php artisan test` untuk aturan di server, dan `npm run uji` untuk memastikan hitungan di ponsel sama dengan server.

## Keamanan

- Harga, voucher, hadiah, stok, dan jam buka selalu dihitung ulang di server. Pesanan ditahan kalau totalnya berbeda dari yang dilihat pembeli.
- Kartu setia dan riwayat dikenali dari kunci acak di ponsel pembeli. Server hanya menyimpan sidiknya, bukan kuncinya.
- Halaman pesanan hanya bisa dibuka dengan alamatnya yang acak sepanjang 40 huruf.
- Kata sandi disimpan dalam bentuk hash. Percobaan masuk dan pemesanan dibatasi per menit.
- Petugas hanya bisa membuka data gerainya sendiri, dan setiap perubahan tercatat beserta pelakunya.
- Akun yang dinonaktifkan atau diganti kata sandinya langsung keluar dari semua perangkat.

## Batas saat ini

- QRIS masih contoh. Situs resmi perlu akun di penyedia pembayaran atas nama usaha pemilik.
- Ongkir dan jarak dihitung lurus ditambah 30 persen. Kurirnya diatur gerai, belum tersambung ke jasa kirim.
- Pemberitahuan muncul selama halamannya masih terbuka di latar belakang. Pemberitahuan setelah ditutup perlu layanan push tersendiri.
- Sudah diuji di server Apache dan lewat https di komputer penguji. `jalankan.bat` belum dicoba di Windows sungguhan, dan situs ini belum pernah dipasang di hosting.
