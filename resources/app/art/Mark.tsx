/*
 * Tanda sementara untuk prototipe: huruf HO di atas hijau sage. Ini bukan logo HOHO Coffee.
 * Setelah pemilik memberi izin, ganti isi berkas ini, components/tanda.blade.php, dan public/favicon.svg dengan logo aslinya.
 */
const LETTERS = 'M16 62.2V33.8H23.3V62.2ZM38 62.2V33.8H45.3V62.2ZM22.3 50.6V44.8H39V50.6ZM63.9 62.6Q60 62.6 57 61.6Q54 60.6 51.9 58.6Q49.8 56.7 48.7 54Q47.7 51.3 47.7 48Q47.7 44.7 48.7 42Q49.8 39.3 51.9 37.4Q54 35.4 57 34.4Q60 33.4 63.9 33.4Q67.7 33.4 70.7 34.4Q73.6 35.4 75.7 37.4Q77.8 39.3 78.9 42Q80 44.7 80 48Q80 51.3 78.9 54Q77.8 56.7 75.7 58.6Q73.6 60.6 70.6 61.6Q67.7 62.6 63.9 62.6ZM63.9 56.8Q66.5 56.8 68.5 55.8Q70.5 54.8 71.5 52.8Q72.6 50.9 72.6 48Q72.6 45.8 72 44.1Q71.4 42.5 70.2 41.4Q69.1 40.3 67.4 39.7Q65.8 39.2 63.9 39.2Q61.2 39.2 59.2 40.1Q57.2 41.1 56.2 43.1Q55.1 45.1 55.1 48Q55.1 50.2 55.7 51.8Q56.4 53.5 57.5 54.6Q58.6 55.7 60.2 56.2Q61.9 56.8 63.9 56.8Z';

export const Mark = ({ className, title }: { className?: string; title?: string }) => (
    <svg viewBox="0 0 96 96" className={className} role={title ? 'img' : undefined} aria-label={title} aria-hidden={title ? undefined : true}>
        <rect width="96" height="96" rx="20" fill="var(--sage)" />
        <path d={LETTERS} fill="#fff" />
    </svg>
);

/** Nama kedai sebagai tulisan biasa. */
export const Wordmark = ({ className }: { className?: string }) => <span className={`merek ${className ?? ''}`}>HOHO <span>COFFEE</span></span>;
