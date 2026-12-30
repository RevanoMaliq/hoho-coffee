/*
 * Gambar menu dan gerai: tiga dimensi, dibuat sendiri dengan Blender dari resep menu dan foto publik.
 * Bukan foto HOHO Coffee. Menu yang sudah punya foto memakai fotonya (kolom products.photo).
 */
import LIST from './gambar.json';

export type Kind = 'minuman' | 'makanan';

/** Alamat berkasnya. Pratinjau satu berkas menggantinya dengan gambar yang tertanam (lihat pratinjau.tsx). */
let locate: (name: string, width: number) => string = (name, width) => `/gambar/3d/${name}-${width}.webp`;
export const setImageSource = (next: typeof locate) => {
    locate = next;
};

export const hasImage = (name: string) => name in LIST;
const widthsOf = (name: string): number[] => (LIST as Record<string, number[]>)[name] ?? [];

type ImageProps = { src: string; srcSet?: string; sizes?: string };

/** Atribut gambar: berkas terbesar sebagai cadangan, sisanya dipilih peramban menurut lebar layarnya. */
export function imageProps(name: string, sizes: string): ImageProps {
    const widths = widthsOf(name);
    const src = locate(name, widths[widths.length - 1]);
    if (widths.length < 2 || src.startsWith('data:')) return { src };

    return { src, srcSet: widths.map((w) => `${locate(name, w)} ${w}w`).join(', '), sizes };
}

/** Untuk <source>, yang selalu membutuhkan srcSet walau ukurannya hanya satu. */
export function sourceProps(name: string, sizes: string): { srcSet: string; sizes?: string } {
    const { src, srcSet, sizes: used } = imageProps(name, sizes);

    return { srcSet: srcSet ?? src, sizes: used };
}

export type Recipe = { kind: Kind; name: string };

/** Nama gambar yang bisa dipilih di panel, disimpan di kolom products.art. */
export const ART: Recipe[] = [
    ...['americano', 'aren-latte', 'coffee-latte', 'spanish-latte', 'coffee-mocha', 'pandan-latte', 'irish-latte', 'copa-latte', 'banana-espresso', 'matcha-espresso', 'matcha-milk', 'ice-chocolate', 'banana-milk', 'white-berry', 'black-tea-latte', 'cendol-dawet', 'flotho', 'orange-float', 'oreo-rhum', 'regal-rhum', 'berry-lemonade', 'lemon-yakult', 'lychee-yakult', 'lemon-tea', 'lychee-tea', 'strawberry-tea', 'honey'].map((name) => ({ kind: 'minuman' as const, name })),
    ...['suki-s', 'suki-l', 'siomay-mentai', 'roti-panggang', 'hotabak', 'jasuke', 'japan-bowl', 'platter'].map((name) => ({ kind: 'makanan' as const, name })),
];

const PLAIN: Record<Kind, string> = { minuman: 'coffee-latte', makanan: 'platter' };

/** Gambar untuk satu menu dengan pilihan pembeli: panas memakai cangkir, dan esnya berkurang sesuai takaran. */
export function imageFor(art: string | null, kind: Kind, effects: readonly string[] = []): string {
    const known = ART.some((a) => a.name === art && a.kind === kind) ? art! : PLAIN[kind];
    if (kind === 'makanan') return effects.includes('besar') && known === 'suki-s' ? 'suki-l' : known;
    const wanted = effects.includes('panas') ? `${known}-panas` : effects.includes('es-tanpa') ? `${known}-es0` : effects.includes('es-sedikit') ? `${known}-es1` : `${known}-es2`;

    return hasImage(wanted) ? wanted : `${known}-es2`;
}

export const EMPTY_GLASS = 'kosong-es0';

/** Tambahan yang berdiri di samping gelas. */
export const EXTRAS: Record<string, string> = { espresso: 'tambah-espresso', 'es-krim': 'tambah-es-krim', cookies: 'tambah-cookies', sirup: 'tambah-sirup' };
