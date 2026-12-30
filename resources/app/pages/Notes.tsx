import { useSignals } from '@preact/signals-react/runtime';
import type { ReactNode } from 'react';
import { Footer, PageHead } from '../parts/chrome';
import { rupiah } from '../lib/format';
import { PREVIEW } from '../lib/mode';
import { catalog } from '../state/catalog';
import type { Product } from '../types';
import { Notice } from '../ui/controls';

const A = ({ to, children }: { to: string; children: ReactNode }) => <a href={to} target="_blank" rel="noopener">{children}</a>;

const pick = (source: Product['priceSource']) => catalog.value.products.filter((p) => p.priceSource === source).map((p) => p.name);
const names = (list: string[]) => (list.length > 1 ? `${list.slice(0, -1).join(', ')}, dan ${list[list.length - 1]}` : list[0]);

/** Mana yang fakta, mana yang tebakan, mana yang contoh. Supaya pemilik bisa langsung mengoreksi. */
export function Notes() {
    useSignals();
    const s = catalog.value.settings;
    const guessed = pick('perkiraan');
    const reviewed = pick('ulasan');

    return (
        <main className="halaman tulisan">
            <PageHead title="Asal data di website ini">
                <p>{catalog.value.prototype ? 'Website ini prototipe independen yang dibuat untuk diusulkan ke HOHO Coffee. HOHO Coffee belum memeriksa atau menyetujuinya.' : 'Catatan asal data menu dan gerai.'}</p>
            </PageHead>
            <section className="blok">
                <h2>Dari sumber publik</h2>
                <p>Dicek 29 Desember 2026.</p>
                <dl className="sumber">
                    <div><dt>Nama, kalimat "HOme away from HOme", tiga gerai, nomor WhatsApp</dt><dd><A to="https://linktr.ee/hohocoffee_">linktr.ee/hohocoffee_</A></dd></div>
                    <div><dt>Jam buka Tunjungan dan G-Walk, nilai Google</dt><dd>Restaurant Guru dan Wanderlog, yang menyalin Google Maps</dd></div>
                    <div><dt>Dua lantai, area luar, komik, permainan, bentuk gerai, dan kisaran harga 2026</dt><dd>IDN Times, 27 April 2026</dd></div>
                    <div><dt>Warna hijau sage dan putih</dt><dd>Gambar profil HOHO Coffee di <A to="https://linktr.ee/hohocoffee_">Linktree</A></dd></div>
                    <div><dt>Daftar menu dan harga</dt><dd><A to="https://carikulinerindonesia.com/11086005/hoho-coffee-genteng">Salinan menu GoFood</A>, 26 April 2023</dd></div>
                    <div><dt>FLOTHO, Hotabak, Spanish Latte, Jasuke, Japan Bowl, dan Platter</dt><dd>Disebut di Wanderlog, Jawa Pos (Oktober 2025), dan IDN Times (April 2026)</dd></div>
                </dl>
            </section>
            <section className="blok">
                <h2>Perlu dipastikan ke gerai</h2>
                <ul>
                    <li>Sebagian besar harga berasal dari 2023, jadi bisa sudah berubah.</li>
                    {reviewed.length > 0 && <li>Harga {names(reviewed)} adalah angka kira-kira dari ulasan atau liputan.</li>}
                    {guessed.length > 0 && <li>Harga {names(guessed)} hanya tebakan.</li>}
                    <li>Menu "honey series" disebut Jawa Pos, tetapi daftarnya belum ditemukan, jadi belum dimasukkan.</li>
                    <li>Kandungan sirup rasa rum, karena penting bagi pembeli muslim.</li>
                    <li>Fasilitas di G-Walk, jam buka PTC, dan titik peta kedua gerai itu.</li>
                    <li>Jumlah meja di setiap gerai.</li>
                </ul>
            </section>
            <section className="blok">
                <h2>Usulan, bukan aturan HOHO Coffee</h2>
                <ul>
                    <li>Pilihan suhu, ukuran besar, takaran gula, dan takaran es. Pilihan gula diusulkan karena ada pengunjung yang menulis minumannya terlalu manis (Lemon8, 2023).</li>
                    <li>Ukuran rasa kopi, manis, susu, dan segar. Diperkirakan dari bahannya, bukan dicicipi.</li>
                    <li>Kartu setia: {s.card_windows} minuman, lalu satu gratis sampai {rupiah(s.reward_max)}.</li>
                    <li>Ongkir {rupiah(s.delivery_base)} untuk {s.delivery_base_km} km pertama, lalu {rupiah(s.delivery_per_km)} per km, paling jauh {s.delivery_radius} km.</li>
                    <li>Perkiraan waktu siap, dihitung dari antrean dan jumlah minuman.</li>
                    <li>Semua voucher.</li>
                </ul>
                <p>Semuanya bisa diubah dari panel tanpa menyentuh kode.</p>
            </section>
            <section className="blok">
                <h2>Contoh buatan</h2>
                <p>Pesanan, pelanggan, dan laporan di panel dibuat oleh komputer supaya panelnya tidak kosong. Pembayaran di sini simulasi. Semua gambar minuman, makanan, meja kafe, dan gerai dibuat dengan komputer (tiga dimensi) untuk prototipe ini, bukan foto. Warna minumannya mengikuti bahan di menu, sedangkan gelas, piring, dan penyajian aslinya bisa berbeda. Bentuk gerai Tunjungan mengikuti foto di IDN Times, dan isi ruangannya dibayangkan. Logo dan foto HOHO Coffee belum dipakai karena menunggu izin.</p>
            </section>
            <Footer small />
        </main>
    );
}

export function Privacy() {
    return (
        <main className="halaman tulisan">
            <PageHead title="Privasi" />
            {PREVIEW && <Notice>Di pratinjau ini tidak ada yang dikirim ke mana pun. Semua yang kamu isi hanya tersimpan di peramban ini.</Notice>}
            <section className="blok">
                <h2>Yang disimpan di ponselmu</h2>
                <p>Isi keranjang, nama, nomor WhatsApp, gerai pilihan, dan satu kunci acak yang menjadi kartu setiamu. Menghapus data peramban menghapus semuanya.</p>
                <h2>Yang dikirim saat memesan</h2>
                <p>Nama, nomor WhatsApp, isi pesanan, dan alamat bila minta diantar. Dipakai untuk menyiapkan pesananmu dan menghubungimu kalau ada masalah.</p>
                <h2>Lokasi</h2>
                <p>Hanya dibaca setelah kamu menekan tombol lokasi. Untuk mencari gerai terdekat, jaraknya dihitung di ponselmu. Kalau minta diantar, lokasinya ikut dikirim untuk menghitung ongkir, tetapi yang disimpan hanya jaraknya.</p>
                <h2>Yang tidak dilakukan</h2>
                <p>Tidak ada pelacak iklan, tidak ada kuki pihak ketiga, dan datamu tidak dijual.</p>
            </section>
            <Footer small />
        </main>
    );
}
