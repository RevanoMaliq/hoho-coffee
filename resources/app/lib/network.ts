import { signal } from '@preact/signals-react';

/** Salah selama ponsel tidak tersambung ke internet. */
export const online = signal(navigator.onLine !== false);

const failedImages = () => document.querySelectorAll<HTMLImageElement>('img[data-gagal]');

/** Gambar yang gagal dimuat disembunyikan, lalu dicoba lagi begitu ponsel tersambung. */
export function watchNetwork() {
    const mark = (failed: boolean) => (event: Event) => event.target instanceof HTMLImageElement && event.target.toggleAttribute('data-gagal', failed);
    // Didengar di document, karena kabar "load" dari gambar tidak pernah sampai ke window.
    document.addEventListener('error', mark(true), true);
    document.addEventListener('load', mark(false), true);
    addEventListener('offline', () => (online.value = false));
    addEventListener('online', () => {
        online.value = true;
        failedImages().forEach((image) => (image.src = image.src));
    });
}
