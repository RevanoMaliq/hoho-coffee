import { computed, effect, signal } from '@preact/signals-react';
import { distanceTo } from '../lib/geo';
import { openState } from '../lib/hours';
import { read, write } from '../lib/storage';
import type { Method, Payment, Place, Store } from '../types';
import { catalog, now, storeBySlug } from './catalog';
import { toast } from './ui';

export type Table = { token: string | null; name: string; store: string };
type Session = { store: string | null; method: Method; table: Table | null; place: Place; name: string; phone: string; payment: Payment };

const EMPTY: Session = { store: null, method: 'ambil', table: null, place: { area: null, lat: null, lng: null, address: '' }, name: '', phone: '', payment: 'qris' };

export const session = signal<Session>({ ...EMPTY, ...read<Partial<Session>>('sesi', {}) });
effect(() => write('sesi', session.value));

export const patch = (changes: Partial<Session>) => {
    session.value = { ...session.value, ...changes };
};

export const hasPlace = computed(() => session.value.place.area !== null || session.value.place.lat !== null);
export const distances = computed(() => new Map(catalog.value.stores.map((s) => [s.slug, distanceTo(s, session.value.place, catalog.value.areas)])));

/** Gerai diurutkan: yang terdekat bila lokasi diketahui, selain itu menurut urutan pemilik. */
export const storesByDistance = computed(() => [...catalog.value.stores].sort((a, b) => (distances.value.get(a.slug) ?? 0) - (distances.value.get(b.slug) ?? 0)));

/** Gerai yang dipilih, atau gerai buka terdekat bila belum memilih. */
export const store = computed<Store>(() => {
    const chosen = storeBySlug(session.value.store);
    if (chosen) return chosen;

    return storesByDistance.value.find((s) => openState(s, now.value).takesOrders) ?? storesByDistance.value[0];
});
export const storeChosen = computed(() => storeBySlug(session.value.store) !== undefined);
export const openNow = computed(() => openState(store.value, now.value));

export const METHODS: Record<Method, { name: string; short: string; icon: 'jalan' | 'motor' | 'meja'; hint: string }> = {
    ambil: { name: 'Ambil sendiri', short: 'Ambil', icon: 'jalan', hint: 'Pesan dari mana saja, ambil tanpa antre' },
    antar: { name: 'Diantar', short: 'Antar', icon: 'motor', hint: 'Dibawa kurir ke alamatmu' },
    meja: { name: 'Minum di sini', short: 'Di meja', icon: 'meja', hint: 'Pesan dari kursi, diantar ke meja' },
};

export function chooseStore(slug: string) {
    const target = storeBySlug(slug);
    const { method, table } = session.value;
    const fits = target && (method !== 'meja' || target.dineIn) && (method !== 'antar' || target.delivery);
    patch({ store: slug, method: fits ? method : 'ambil', table: table?.store === slug ? table : null });
}

/** `keepStore` dipakai saat pesan bareng, karena gerainya sudah ditentukan pembuatnya. */
export function chooseMethod(method: Method, keepStore = false) {
    const current = store.value;
    const fits = (s: Store) => (method === 'meja' ? s.dineIn : method === 'antar' ? s.delivery : true);
    // Untuk diantar, gerai terdekat dari alamat berarti ongkir paling murah.
    const nearest = method === 'antar' && hasPlace.value && !keepStore ? storesByDistance.value.find(fits) : undefined;
    if (nearest && nearest.slug !== current.slug) {
        patch({ method, store: nearest.slug });

        return toast(`Diantar dari ${nearest.name}, gerai terdekat dari alamatmu.`);
    }
    if (fits(current)) return patch({ method, store: current.slug });
    const other = storesByDistance.value.find(fits);
    if (other) patch({ method, store: other.slug });
}
