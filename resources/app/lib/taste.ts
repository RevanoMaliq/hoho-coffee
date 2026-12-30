import type { Product, Taste, TasteKey } from '../types';

export const TASTE_NAMES: Record<TasteKey, string> = { kopi: 'Kopi', manis: 'Manis', susu: 'Susu', segar: 'Segar' };

const SHIFT: Record<string, Partial<Taste>> = {
    'gula-kurang': { manis: -1.5 }, 'gula-tanpa': { manis: -3 }, sirup: { manis: 1 }, espresso: { kopi: 1.5, susu: -0.5 }, 'es-krim': { susu: 1, manis: 1 }, cookies: { manis: 0.5 },
    panas: { segar: -1 }, 'es-tanpa': { segar: -0.5 }, 'susu-oat': { susu: -0.5 },
};

/** Ukuran rasa setelah pilihan diterapkan. Perkiraan dari resepnya, bukan hasil mencicipi. */
export function tasteWith(base: Taste, effects: readonly string[]): Taste {
    const result = { ...base };
    for (const effect of effects) {
        for (const [key, value] of Object.entries(SHIFT[effect] ?? {}) as [TasteKey, number][]) {
            // Minuman yang memang tidak manis tidak berubah saat gulanya dikurangi.
            if (value < 0 && base[key] === 0) continue;
            result[key] = Math.max(0, Math.min(5, result[key] + value));
        }
    }

    return result;
}

/** Seberapa jauh rasa sebuah menu dari yang diinginkan. Nol berarti persis. */
export function tasteGap(product: Product, wish: Partial<Taste>): number {
    if (!product.taste) return Infinity;
    let sum = 0;
    for (const [key, value] of Object.entries(wish) as [TasteKey, number][]) sum += (product.taste[key] - value) ** 2 * (key === 'kopi' ? 1.6 : 1);

    return Math.sqrt(sum);
}
