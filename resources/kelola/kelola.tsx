import { chime, unlockSound } from '../app/lib/sound';
import { read, write } from '../app/lib/storage';
import { angkaDari, kabari, kirim, pilih, ribuan, semua } from './bantu';
import './elemen';
import { pasangFormulirMenu } from './formulir-menu';
import { pasangGrafik } from './grafik';

unlockSound();
pasangGrafik();
pasangFormulirMenu();

const pesan = pilih('#kabar')?.dataset.pesan;
if (pesan) kabari(pesan);

/* ---------- Pesanan baru ---------- */

const { denyut, papan } = document.body.dataset;
let terakhir = Number(document.body.dataset.terakhir ?? 0);
if (denyut) {
    const periksa = async () => {
        if (document.hidden) return;
        const kini = await kirim<{ baru: number; terakhir: number }>(denyut).catch(() => null);
        if (!kini) return;
        semua('[data-lencana-baru]').forEach((node) => (node.textContent = kini.baru ? String(kini.baru) : ''));
        // Papan barista punya bunyinya sendiri.
        if (kini.terakhir > terakhir && papan) {
            kabari('Ada pesanan baru', { label: 'Buka papan', href: papan });
            if (read('bunyi', true)) chime('baru');
        }
        terakhir = Math.max(terakhir, kini.terakhir);
    };
    setInterval(periksa, 15_000);
    document.addEventListener('visibilitychange', periksa);
}

/* ---------- Formulir ---------- */

document.addEventListener('change', (event) => {
    const field = event.target as HTMLInputElement;
    if (field.matches('[data-kirim]')) field.form?.requestSubmit();
    if (field.matches('[data-libur]')) field.closest('.jam-gerai > div')?.toggleAttribute('data-libur', field.checked);
});

document.addEventListener('submit', async (event) => {
    const form = event.target as HTMLFormElement;
    const button = (event as SubmitEvent).submitter as HTMLButtonElement | null;

    // Alamat hasil saringan dibuat pendek: isian yang kosong tidak ikut.
    if (form.method === 'get') {
        semua<HTMLInputElement>('input, select', form).filter((field) => !field.value).forEach((field) => (field.disabled = true));

        return;
    }
    if (form.matches('[data-langsung]')) {
        event.preventDefault();
        await ubahKeadaan(form, button!);

        return;
    }
    if (form.dataset.terkirim) return event.preventDefault();
    form.dataset.terkirim = '1';
    button?.classList.add('sibuk');
});
addEventListener('pageshow', () => {
    semua<HTMLFormElement>('[data-terkirim]').forEach((form) => delete form.dataset.terkirim);
    semua('.sibuk').forEach((node) => node.classList.remove('sibuk'));
    semua<HTMLInputElement>('form[method="get"] :disabled').forEach((field) => (field.disabled = false));
});

/** Menu habis: tombolnya langsung berubah, dan kembali bila server menolak. */
async function ubahKeadaan(form: HTMLFormElement, button: HTMLButtonElement) {
    const buttons = semua<HTMLButtonElement>('button[name="keadaan"]', form);
    const before = buttons.find((b) => b.getAttribute('aria-pressed') === 'true');
    const press = (to?: HTMLButtonElement) => buttons.forEach((b) => b.setAttribute('aria-pressed', String(b === to)));
    press(button);
    try {
        await kirim(form.action, { gerai: Number(new FormData(form).get('gerai')), keadaan: button.value });
        kabari(`${form.dataset.nama}: ${button.textContent!.trim().toLowerCase()}.`);
    } catch (error) {
        press(before);
        kabari((error as Error).message);
    }
    const count = semua('.habis-daftar button[aria-pressed="true"]:not([value="ada"])').length;
    const label = pilih('[data-jumlah-habis]');
    if (label) label.textContent = count ? `${count} menu sedang habis` : 'Semua menu tersedia';
}

/** Harga ditulis dengan titik ribuan sambil diketik, dan posisi kursornya dijaga. */
function rapikanHarga(input: HTMLInputElement) {
    const caret = input.selectionStart ?? input.value.length;
    const left = input.value.slice(0, caret).replace(/\D/g, '').length;
    const text = input.value.replace(/\D/g, '') ? ribuan(angkaDari(input.value)) : '';
    if (text === input.value) return;
    input.value = text;
    let at = 0;
    for (let seen = 0; at < text.length && seen < left; at++) if (/\d/.test(text[at])) seen++;
    input.setSelectionRange(at, at);
}

/* Daftar harga: hitung berapa yang berubah, dan jangan sampai hilang karena salah tekan. */
const daftarHarga = pilih<HTMLFormElement>('form[data-harga]');
const berubah = () => (daftarHarga ? semua<HTMLInputElement>('input[data-rupiah]', daftarHarga).filter((i) => angkaDari(i.value) !== angkaDari(i.defaultValue)) : []);
document.addEventListener('input', (event) => {
    const field = event.target as HTMLInputElement;
    if (field.matches('[data-rupiah]')) rapikanHarga(field);
    if (field.matches('[data-saring]')) saring(field);
    if (field.matches('[data-titik]')) pisahkanTitik(field);
    if (daftarHarga?.contains(field)) {
        const count = berubah().length;
        field.toggleAttribute('data-berubah', field.matches('[data-rupiah]') && angkaDari(field.value) !== angkaDari(field.defaultValue));
        const bar = pilih('.batang-simpan', daftarHarga)!;
        bar.hidden = !count;
        pilih('[data-jumlah]', bar)!.textContent = `${count} harga berubah`;
    }
});
addEventListener('beforeunload', (event) => {
    if (berubah().length && !daftarHarga!.dataset.terkirim) event.preventDefault();
});

/** Menyaring daftar di halaman yang sama tanpa memuat ulang. */
function saring(input: HTMLInputElement) {
    const words = input.value.toLowerCase().split(/\s+/).filter(Boolean);
    semua(`${input.dataset.saring} [data-cari]`).forEach((row) => (row.hidden = !words.every((w) => row.dataset.cari!.includes(w))));
    semua(`${input.dataset.saring} [data-kelompok]`).forEach((group) => (group.hidden = !semua('[data-cari]', group).some((row) => !row.hidden)));
}

/** Titik peta dari Google Maps berbentuk "-7.2624, 112.7391". Tempel di salah satu kotak, keduanya terisi. */
function pisahkanTitik(input: HTMLInputElement) {
    const parts = input.value.match(/(-?\d{1,3}\.\d+)\s*,\s*(-?\d{1,3}\.\d+)/);
    if (!parts) return;
    pilih<HTMLInputElement>('[name="lintang"]')!.value = parts[1];
    pilih<HTMLInputElement>('[name="bujur"]')!.value = parts[2];
}

document.addEventListener('click', (event) => {
    const target = (event.target as Element).closest<HTMLElement>('[data-cetak], [data-samakan], [data-akun], [data-tambah-baris], [data-salin], [data-bunyi]');
    if (!target) return;
    if (target.matches('[data-cetak]')) window.print();
    if (target.matches('[data-akun]')) {
        pilih<HTMLInputElement>('[name="email"]')!.value = target.dataset.akun!;
        const password = pilih<HTMLInputElement>('[name="password"]')!;
        password.value = target.dataset.sandi!;
        password.form!.requestSubmit();
    }
    if (target.matches('[data-samakan]')) {
        const rows = semua('.jam-gerai > div');
        const [open, close] = semua<HTMLInputElement>('input[type="time"]', rows[0]).map((i) => i.value);
        rows.slice(1).forEach((row) => {
            const [a, b] = semua<HTMLInputElement>('input[type="time"]', row);
            [a.value, b.value] = [open, close];
        });
        kabari('Semua hari disamakan dengan Senin. Jangan lupa disimpan.');
    }
    if (target.matches('[data-tambah-baris]')) {
        const list = pilih(`#${target.dataset.tambahBaris}`)!;
        const row = (pilih<HTMLTemplateElement>('template', list)!.content.cloneNode(true) as DocumentFragment).firstElementChild!;
        row.innerHTML = row.innerHTML.replaceAll('BARU', `baru${Date.now()}`);
        list.append(row);
        pilih<HTMLInputElement>('input', row)?.focus();
    }
    if (target.matches('[data-salin]')) navigator.clipboard?.writeText(target.dataset.salin!).then(() => kabari('Sudah disalin.'), () => kabari('Tidak bisa menyalin. Pilih tulisannya, lalu salin sendiri.'));
    if (target.matches('[data-bunyi]')) {
        const on = !read('bunyi', true);
        write('bunyi', on);
        kabari(on ? 'Bunyi pesanan baru dinyalakan.' : 'Bunyi pesanan baru dimatikan.');
        if (on) chime('baru');
    }
});

/* ---------- Aturan: contoh hitungan ikut berubah ---------- */

const aturan = pilih<HTMLFormElement>('form[data-aturan]');
if (aturan) {
    const value = (name: string) => angkaDari(pilih<HTMLInputElement>(`[name="${name}"]`, aturan)!.value);
    const show = (name: string, text: string) => semua(`[data-hitung="${name}"]`, aturan).forEach((node) => (node.textContent = text));
    const hitung = () => {
        const fee = (km: number) => value('delivery_base') + Math.ceil(Math.max(0, km - value('delivery_base_km'))) * value('delivery_per_km');
        const wait = (drinks: number, food = false) => {
            const minutes = Math.max(value('prep_minutes') + Math.ceil((drinks * value('drink_seconds')) / 60), food ? value('food_minutes') : 0);

            return `${minutes} sampai ${minutes + Math.max(3, Math.ceil(minutes * 0.3))} menit`;
        };
        [2, 4, 6].forEach((km) => show(`ongkir-${km}`, km > value('delivery_radius') ? 'di luar jangkauan' : `Rp${ribuan(fee(km))}`));
        show('tunggu-1', wait(1));
        show('tunggu-6', wait(6));
        show('tunggu-makanan', wait(2, true));
        show('kartu', `Minuman ke-${value('card_windows') + 1} gratis, sampai harga Rp${ribuan(value('reward_max'))}.`);
    };
    aturan.addEventListener('input', hitung);
    hitung();
}
