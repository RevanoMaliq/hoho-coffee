import type { Catalog, ItemInput, Method, Option, Place, Product, Store, Voucher } from '../types';
import { distanceTo } from './geo';
import { rupiah } from './format';
import { local, minutesText } from './time';

/*
 * Hitungan yang sama dengan App\Services\Pricing di server, supaya total langsung terlihat saat pilihan diubah.
 * Server tetap menghitung ulang saat pesanan dikirim. Kesamaannya dijaga oleh tests/fixtures/hitung.json.
 */

export type Line = { product: Product; quantity: number; options: Option[]; note: string | null; person: string | null; unit: number; subtotal: number };

export type QuoteInput = {
    store: Store;
    method: Method;
    items: ItemInput[];
    voucher?: Voucher | null;
    voucherCode?: string | null;
    useReward?: boolean;
    rewards?: number;
    hasOrdered?: boolean;
    usedVouchers?: string[];
    place?: Pick<Place, 'area' | 'lat' | 'lng'>;
    at: number;
    isGroup?: boolean;
};

export type Quote = {
    lines: Line[];
    subtotal: number;
    rewardDiscount: number;
    voucherDiscount: number;
    voucherProblem: string | null;
    deliveryFee: number;
    distance: number | null;
    total: number;
    drinks: number;
    itemCount: number;
    problems: string[];
    wait: [number, number];
};

/** Pilihan yang sah untuk satu menu. Yang kosong diisi bawaannya, dan takaran es hilang untuk minuman panas. */
export function resolveOptions(catalog: Catalog, product: Product, chosen: readonly number[]): Option[] {
    const result: { option: Option; slug: string }[] = [];
    for (const id of product.groups) {
        const group = catalog.groups.find((g) => g.id === id);
        if (!group) continue;
        if (group.multiple) {
            for (const option of group.options) {
                const times = Math.min(3, chosen.filter((c) => c === option.id).length);
                for (let i = 0; i < times; i++) result.push({ option, slug: group.slug });
            }
            continue;
        }
        const option = group.options.find((o) => chosen.includes(o.id)) ?? group.options.find((o) => o.default) ?? group.options[0];
        if (option) result.push({ option, slug: group.slug });
    }
    const hot = result.some((r) => r.option.effect === 'panas');

    return result.filter((r) => !(hot && r.slug === 'es')).map((r) => r.option);
}

export const unitPrice = (product: Product, options: Option[]) => product.price + options.reduce((n, o) => n + o.price, 0);

export function resolveLines(catalog: Catalog, items: ItemInput[]): Line[] {
    return items.flatMap((item) => {
        const product = catalog.products.find((p) => p.id === item.product);
        if (!product) return [];
        const options = resolveOptions(catalog, product, item.options);
        const unit = unitPrice(product, options);

        return [{ product, quantity: item.quantity, options, note: item.note || null, person: item.person || null, unit, subtotal: unit * item.quantity }];
    });
}

export function deliveryFee(catalog: Catalog, km: number): number {
    const s = catalog.settings;

    return s.delivery_base + Math.ceil(Math.max(0, km - s.delivery_base_km)) * s.delivery_per_km;
}

export function waitRange(catalog: Catalog, store: Store, drinks: number, hasFood: boolean, km: number | null = null): [number, number] {
    const s = catalog.settings;
    let minutes = s.prep_minutes + Math.ceil(((store.drinksAhead + drinks) * s.drink_seconds) / 60 / Math.max(1, store.bars));
    if (hasFood) minutes = Math.max(minutes, s.food_minutes);
    const ride = km === null ? 0 : Math.ceil(km * s.delivery_minutes_per_km) + 5;

    return [minutes + ride, minutes + Math.max(3, Math.ceil(minutes * 0.3)) + ride];
}

const METHOD_NAMES: Record<Method, string> = { ambil: 'ambil sendiri', antar: 'diantar', meja: 'minum di sini' };

/** Alasan voucher belum bisa dipakai, atau null bila bisa. */
export function voucherProblem(v: Voucher, input: QuoteInput, subtotal: number, drinks: number): string | null {
    const now = local(input.at);
    const time = minutesText(now.minutes).replace('.', ':');
    if (v.endsOn && v.endsOn < now.date) return 'Voucher ini sudah tidak berlaku.';
    if (v.fromTime && v.toTime && (time < v.fromTime || time > v.toTime)) return `Berlaku pukul ${v.fromTime.replace(':', '.')} sampai ${v.toTime.replace(':', '.')}.`;
    if (v.methods && !v.methods.includes(input.method)) return `Berlaku untuk ${v.methods.map((m) => METHOD_NAMES[m]).join(' atau ')}.`;
    if (v.group && !input.isGroup) return 'Berlaku untuk pesan bareng.';
    if (subtotal < v.minSubtotal) return `Belanja ${rupiah(v.minSubtotal - subtotal)} lagi untuk memakai voucher ini.`;
    if (drinks < v.minDrinks) return `Tambah ${v.minDrinks - drinks} minuman lagi untuk memakai voucher ini.`;
    if (v.firstOrder && input.hasOrdered) return 'Hanya untuk pesanan pertama.';
    if (v.perMember && input.usedVouchers?.includes(v.code)) return 'Voucher ini sudah pernah kamu pakai.';

    return null;
}

export function voucherAmount(v: Voucher, base: number, fee: number): number {
    let amount = v.kind === 'persen' ? Math.floor((base * v.amount) / 100) : v.kind === 'ongkir' ? Math.min(v.amount, fee) : v.amount;
    if (v.maxDiscount) amount = Math.min(amount, v.maxDiscount);

    return v.kind === 'ongkir' ? amount : Math.min(amount, base);
}

export function quote(catalog: Catalog, input: QuoteInput): Quote {
    const lines = resolveLines(catalog, input.items);
    const s = catalog.settings;
    const subtotal = lines.reduce((n, l) => n + l.subtotal, 0);
    const drinks = lines.reduce((n, l) => n + (l.product.kind === 'minuman' ? l.quantity : 0), 0);
    const problems = lines.filter((l) => input.store.stops.includes(l.product.id)).map((l) => `${l.product.name} sedang habis di gerai ini.`);

    let rewardDiscount = 0;
    if (input.useReward && (input.rewards ?? 0) > 0 && drinks > 0) {
        rewardDiscount = Math.min(s.reward_max, Math.max(...lines.filter((l) => l.product.kind === 'minuman').map((l) => l.unit)));
    }

    let fee = 0;
    let distance: number | null = null;
    if (input.method === 'antar') {
        distance = input.place && input.store.delivery ? distanceTo(input.store, input.place, catalog.areas) : null;
        if (!input.store.delivery) {
            problems.push('Gerai ini belum melayani antar.');
        } else if (distance === null) {
            problems.push('Pilih daerah tujuan dulu supaya ongkir bisa dihitung.');
        } else {
            fee = deliveryFee(catalog, distance);
            if (distance > s.delivery_radius) problems.push(`Alamat ini sekitar ${distance.toLocaleString('id-ID', { minimumFractionDigits: 1 })} km dari gerai. Antar paling jauh ${s.delivery_radius} km.`);
            if (subtotal < s.delivery_min) problems.push(`Untuk diantar, belanja paling sedikit ${rupiah(s.delivery_min)}.`);
        }
    }

    const problem = input.voucher ? voucherProblem(input.voucher, input, subtotal, drinks) : null;
    const voucherDiscount = input.voucher && !problem ? voucherAmount(input.voucher, subtotal - rewardDiscount, fee) : 0;

    return {
        lines, subtotal, rewardDiscount, voucherDiscount, voucherProblem: problem, deliveryFee: fee, distance, drinks,
        total: subtotal - rewardDiscount - voucherDiscount + fee, itemCount: lines.reduce((n, l) => n + l.quantity, 0), problems,
        wait: waitRange(catalog, input.store, drinks, lines.some((l) => l.product.kind !== 'minuman'), distance),
    };
}

/** Pilihan yang berbeda dari biasanya, mis. "Panas, gula sedikit, 2x espresso". */
export function optionText(options: { name: string; default: boolean; group?: string }[], groupNames?: (index: number) => string): string {
    const counted = new Map<string, number>();
    options.forEach((o, i) => {
        if (o.default) return;
        const group = (o.group ?? groupNames?.(i) ?? '').toLowerCase();
        const name = ['gula', 'es'].includes(group) && !/gula|es\b/i.test(o.name) ? `${group} ${o.name.toLowerCase()}` : o.name.toLowerCase();
        counted.set(name, (counted.get(name) ?? 0) + 1);
    });
    const text = [...counted].map(([name, n]) => (n > 1 ? `${n}x ${name}` : name)).join(', ');

    return text ? text[0].toUpperCase() + text.slice(1) : '';
}
