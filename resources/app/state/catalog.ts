import { computed, signal } from '@preact/signals-react';
import { api } from '../api';
import { optionText } from '../lib/pricing';
import { normalize } from '../lib/search';
import { read, write } from '../lib/storage';
import type { Catalog, Option, OptionGroup, Product, Store } from '../types';

export const catalog = signal<Catalog>(null as unknown as Catalog);
export const catalogError = signal<string | null>(null);

/** Jam menurut server, dimajukan setiap setengah menit. Menghindari jam ponsel yang salah. */
export const now = signal(Date.now());
let skew = 0;
export const serverNow = () => Date.now() + skew;
export function syncClock(iso: string | null) {
    if (iso) skew = Date.parse(iso) - Date.now();
    now.value = serverNow();
}

export const productById = computed(() => new Map(catalog.value.products.map((p) => [p.id, p])));
export const productBySlug = computed(() => new Map(catalog.value.products.map((p) => [p.slug, p])));
export const groupById = computed(() => new Map(catalog.value.groups.map((g) => [g.id, g])));
export const searchIndex = computed(() => {
    const names = new Map(catalog.value.categories.map((c) => [c.id, c.name]));

    return new Map(catalog.value.products.map((p) => [p.id, normalize([p.name, p.description, ...p.tags, names.get(p.category)].join(' '))]));
});

export const groupsOf = (product: Product): OptionGroup[] => product.groups.map((id) => groupById.value.get(id)).filter((g): g is OptionGroup => !!g);
/** Pilihan yang berbeda dari biasanya untuk satu menu, mis. "Panas, gula sedikit". */
export const chosenText = (product: Product, options: Option[]) => optionText(options, (i) => groupsOf(product).find((g) => g.options.includes(options[i]))?.slug ?? '');
export const storeBySlug = (slug: string | null): Store | undefined => catalog.value.stores.find((s) => s.slug === slug);

/** Isi yang ditanam server di halaman, supaya menu tampil tanpa permintaan kedua. */
export function embedded(): Catalog | null {
    const node = document.getElementById('awal');
    if (!node?.textContent) return null;
    syncClock(node.dataset.waktu ?? null);

    return JSON.parse(node.textContent) as Catalog;
}

export async function loadCatalog(): Promise<void> {
    const first = embedded() ?? read<Catalog | null>('katalog', null);
    if (first) catalog.value = first;
    try {
        if (!embedded()) catalog.value = await api.catalog();
        write('katalog', catalog.value);
    } catch (error) {
        if (!first) catalogError.value = (error as Error).message;
    }
}

/** Menu habis, antrean, dan jam buka disegarkan selagi halaman terlihat. */
export function keepFresh() {
    let last = Date.now();
    const refresh = async () => {
        if (document.hidden || Date.now() - last < 45_000) return;
        last = Date.now();
        try {
            catalog.value = await api.catalog();
            write('katalog', catalog.value);
        } catch {
            // Data lama masih berguna. Dicoba lagi nanti.
        }
    };
    setInterval(() => (now.value = serverNow()), 15_000);
    setInterval(refresh, 60_000);
    document.addEventListener('visibilitychange', () => {
        now.value = serverNow();
        refresh();
    });
}
