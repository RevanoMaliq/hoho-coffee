export const rupiah = (n: number) => 'Rp' + Math.round(n).toLocaleString('id-ID');

export const angka = (n: number, decimals = 0) => n.toLocaleString('id-ID', { minimumFractionDigits: decimals, maximumFractionDigits: decimals });

const KATA = ['nol', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'delapan', 'sembilan', 'sepuluh'];

/** 3 menjadi "tiga". Di atas sepuluh tetap angka. Pasangannya di server: terbilang() di app/helpers.php. */
export const terbilang = (n: number) => KATA[n] ?? String(n);
export const kapital = (text: string) => text.charAt(0).toUpperCase() + text.slice(1);

/** 62812... menjadi 0812-3456-7890. */
export function phoneText(phone: string | null): string {
    if (!phone) return '';
    const local = '0' + phone.replace(/\D/g, '').replace(/^62/, '').replace(/^0/, '');

    return [local.slice(0, 4), local.slice(4, 8), local.slice(8)].filter(Boolean).join('-');
}

export const isMobile = (phone: string) => /^628\d{7,11}$/.test(phone.replace(/\D/g, '').replace(/^0/, '62').replace(/^8/, '628'));

/** "Aren Latte, Matcha Milk, dan 2 lainnya" */
export function listNames(names: string[], limit = 2): string {
    const shown = names.slice(0, limit);
    const rest = names.length - shown.length;
    if (rest > 0) return `${shown.join(', ')}, dan ${rest} lainnya`;

    return shown.length > 1 ? `${shown.slice(0, -1).join(', ')} dan ${shown[shown.length - 1]}` : (shown[0] ?? '');
}
