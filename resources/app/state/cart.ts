import { computed, effect, signal } from '@preact/signals-react';
import { api } from '../api';
import { quote, type Quote } from '../lib/pricing';
import { read, write } from '../lib/storage';
import type { Group, ItemInput, Product, Voucher } from '../types';
import { catalog, now, productById } from './catalog';
import { member } from './member';
import { session, store } from './session';
import { failed } from './ui';

export type CartLine = ItemInput & { id: string; note: string };

/** Keranjang sendiri, atau bagianku di pesan bareng bila sedang ikut satu. */
export const groupToken = signal<string | null>(read<string | null>('bareng', null));
const cartKey = () => (groupToken.value ? `bareng:${groupToken.value}` : 'keranjang');
/** Keranjang yang dibuka lewat tombol tas: di pesan bareng, isinya ada di halaman bersama. */
export const cartPath = () => (groupToken.value ? `/bareng/${groupToken.value}` : '/keranjang');
export const lines = signal<CartLine[]>(read<CartLine[]>(cartKey(), []));
export const group = signal<Group | null>(null);

export const voucherCode = signal<string | null>(read<string | null>('voucher', null));
export const withReward = signal(false);
export const scheduledAt = signal<number | null>(null);
effect(() => write('voucher', voucherCode.value));

const sameOptions = (a: number[], b: number[]) => a.length === b.length && [...a].sort().join() === [...b].sort().join();

/** Menu yang sudah dihapus pemilik tidak ikut dihitung. */
export const known = computed(() => lines.value.filter((l) => productById.value.has(l.product)));
export const count = computed(() => known.value.reduce((n, l) => n + l.quantity, 0));

function save(value: CartLine[]) {
    lines.value = value;
    write(cartKey(), value);
    if (groupToken.value) syncGroup();
}

export function add(product: Product, options: number[], quantity = 1, note = ''): string {
    const max = 20;
    const same = lines.value.find((l) => l.product === product.id && l.note === note && sameOptions(l.options, options));
    if (same) {
        save(lines.value.map((l) => (l === same ? { ...l, quantity: Math.min(max, l.quantity + quantity) } : l)));

        return same.id;
    }
    const id = Math.random().toString(36).slice(2, 10);
    save([...lines.value, { id, product: product.id, options, quantity: Math.min(max, quantity), note }]);

    return id;
}

export function change(id: string, changes: Partial<Omit<CartLine, 'id'>>) {
    save(lines.value.map((l) => (l.id === id ? { ...l, ...changes } : l)).filter((l) => l.quantity > 0));
}

export const remove = (id: string) => save(lines.value.filter((l) => l.id !== id));
export const restore = (line: CartLine) => save([...lines.value, line]);

export function clearCart() {
    save([]);
    voucherCode.value = null;
    withReward.value = false;
    scheduledAt.value = null;
}

/** Mengisi keranjang dari pesanan lama. Mengembalikan jumlah menu yang sudah tidak ada. */
export function refill(items: { product: number | null; quantity: number; options: { name: string; group: string }[]; note: string | null }[]): number {
    let missing = 0;
    for (const item of items) {
        const product = item.product === null ? undefined : productById.value.get(item.product);
        if (!product) {
            missing++;
            continue;
        }
        const options = item.options.flatMap((o) => catalog.value.groups.find((g) => g.name === o.group && product.groups.includes(g.id))?.options.find((x) => x.name === o.name)?.id ?? []);
        add(product, options, item.quantity, item.note ?? '');
    }

    return missing;
}

/** Semua yang dibayar: milikku saja, atau milik semua orang di pesan bareng. */
export const payable = computed<ItemInput[]>(() => {
    if (!groupToken.value) return known.value.map(({ product, quantity, options, note }) => ({ product, quantity, options, note }));

    return group.value?.members.flatMap((m) => m.items.map((i) => ({ ...i, person: m.name }))) ?? [];
});

export const voucher = computed<Voucher | null>(() => catalog.value.vouchers.find((v) => v.code === voucherCode.value) ?? null);

export const total = computed<Quote>(() =>
    quote(catalog.value, {
        store: store.value, method: session.value.method, items: payable.value, voucher: voucher.value, useReward: withReward.value,
        rewards: member.value.rewards, hasOrdered: member.value.hasOrdered, usedVouchers: member.value.usedVouchers,
        place: session.value.place, at: scheduledAt.value ?? now.value, isGroup: groupToken.value !== null,
    }),
);
export const mine = computed<Quote>(() => quote(catalog.value, { store: store.value, method: 'ambil', items: known.value, at: now.value }));

/* Pesan bareng */

export function enterGroup(value: Group) {
    group.value = value;
    if (groupToken.value === value.token) return;
    groupToken.value = value.token;
    write('bareng', value.token);
    const me = value.members.find((m) => m.me);
    lines.value = (me?.items ?? []).map((i, n) => ({ ...i, note: i.note ?? '', id: `b${n}` }));
    write(cartKey(), lines.value);
    session.value = { ...session.value, store: value.store };
}

export function leaveGroup() {
    groupToken.value = null;
    group.value = null;
    write('bareng', null);
    lines.value = read<CartLine[]>('keranjang', []);
}

let timer = 0;
export const groupSaving = signal(false);
function syncGroup() {
    clearTimeout(timer);
    groupSaving.value = true;
    timer = window.setTimeout(() => pushGroup(false), 500);
}

export async function pushGroup(ready: boolean) {
    const token = groupToken.value;
    if (!token) return;
    clearTimeout(timer);
    groupSaving.value = true;
    try {
        group.value = await api.fillGroup(token, known.value.map(({ product, quantity, options, note }) => ({ product, quantity, options, note })), ready);
    } catch (error) {
        failed(error);
    } finally {
        groupSaving.value = false;
    }
}
