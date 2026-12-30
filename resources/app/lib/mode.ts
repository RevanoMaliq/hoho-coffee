/* Satu kode untuk dua bentuk: aplikasi di atas Laravel, dan pratinjau satu berkas yang jalan tanpa server. */
declare const __PRATINJAU__: boolean;
export const PREVIEW = __PRATINJAU__;

/** Di halaman dua layar, ponsel berjalan di dalam bingkai dengan nama ini. */
export const PHONE_FRAME = 'hoho-ponsel';
export const inPhoneFrame = window.name === PHONE_FRAME;

/** Isi berkas sebelum aplikasinya berjalan, belum termasuk gambar yang menyusul di belakang skripnya. */
const before = PREVIEW ? document.documentElement.outerHTML : '';

/** Berkas ini utuh dengan gambarnya, untuk dimuat lagi di dalam bingkai ponsel. */
export async function pageSource() {
    if (document.readyState === 'loading') await new Promise((done) => document.addEventListener('DOMContentLoaded', done, { once: true }));
    const images = [...document.querySelectorAll('script[data-gambar]')].map((s) => s.outerHTML).join('');

    return `<!DOCTYPE html>${before.replace(/<\/body>\s*<\/html>\s*$/, '')}${images}</body></html>`;
}
