import { phoneText, rupiah } from '../lib/format';
import { isPaused, openState, shiftAt, slots } from '../lib/hours';
import { quote, resolveLines, waitRange, type Line } from '../lib/pricing';
import { read, write } from '../lib/storage';
import { clock, local, startOfDay } from '../lib/time';
import type { BoardAction, Catalog, Group, GroupPerson, ItemInput, Member, Order, OrderItem, PlaceOrder, Status, Store } from '../types';
import { ApiError, type Api } from './index';

/*
 * Tiruan server untuk pratinjau satu berkas. Aturannya mengikuti App\Services\OrderPlacer, OrderFlow, Loyalty, dan GroupOrders,
 * hitungannya memakai lib/pricing.ts yang sama, dan semua datanya tinggal di peramban ini.
 */

/** Detik di setiap tahap barista tiruan. Sama dengan App\Services\DemoBarista. */
const PACE = { start: 8, item: 6, pack: 4, pickup: 25, courier: 10, ride: 15 };
const SECOND = 1000;
const MINUTE = 60 * SECOND;

type Saved = Omit<Order, 'ahead' | 'canCancel' | 'qr' | 'payBefore' | 'windows'> & { day: number; number: number; touched: number };
type Party = Omit<Group, 'members'> & { created: number; members: Omit<GroupPerson, 'total'>[] };
type Db = {
    lastId: number;
    orders: Saved[];
    parties: Party[];
    card: Omit<Member, 'hasOrdered' | 'usedVouchers' | 'stamps'>;
    stamps: (Member['stamps'][number] & { order: string })[];
    /** Kapan layar barista terakhir dibuka. Selama terbuka, barista tiruannya istirahat. */
    board: number;
};

const EMPTY: Db = { lastId: 0, orders: [], parties: [], card: { name: null, phone: null, windows: 0, rewards: 0, drinks: 0 }, stamps: [], board: 0 };
const QUEUE: Status[] = ['diterima', 'diracik'];
const CLOSED: Status[] = ['selesai', 'batal'];
const stepsOf = (o: Saved): Status[] => ['menunggu_bayar', 'diterima', 'diracik', 'siap', ...(o.method === 'antar' ? (['diantar'] as Status[]) : []), 'selesai'];
const NAMES: Record<Status, string> = { menunggu_bayar: 'Belum dibayar', diterima: 'Masuk', diracik: 'Diracik', siap: 'Siap', diantar: 'Diantar', selesai: 'Selesai', batal: 'Dibatalkan' };

const iso = (at: number) => new Date(at).toISOString();
const refuse = (message: string, status = 422): never => {
    throw new ApiError(message, status);
};
const randomToken = (length: number) => Array.from(crypto.getRandomValues(new Uint8Array(length)), (b) => 'abcdefghijkmnpqrstuvwxyz23456789'[b % 32]).join('');

const base = JSON.parse(document.getElementById('awal')!.textContent!) as Catalog;

/* Antrean dan nomor pesanan */

/** Minuman orang lain yang sedang diracik. Angka contoh menurut ramainya jam, supaya perkiraan waktunya tidak selalu sama. */
function crowd(store: Store, now: number): number {
    if (!openState(store, now).open) return 0;
    const { hour } = local(now);

    return Math.round((store.bars * 2 + store.tables / 5) * (hour < 11 ? 0.3 : hour < 14 ? 0.9 : hour < 17 ? 0.7 : hour < 21 ? 1 : 0.5));
}

const isLater = (o: Saved, now: number) => o.scheduledAt !== null && Date.parse(o.promisedAt ?? o.scheduledAt) - now > 30 * MINUTE;
const inQueue = (db: Db, slug: string, now: number) => db.orders.filter((o) => o.store === slug && QUEUE.includes(o.status) && !isLater(o, now));

const catalogNow = (db: Db, now: number): Catalog => ({
    ...base,
    stores: base.stores.map((s) => ({ ...s, drinksAhead: crowd(s, now) + inQueue(db, s.slug, now).reduce((n, o) => n + o.drinkCount, 0) })),
});

function nextNumber(db: Db, store: Store, at: number): { day: number; number: number } {
    const opened = shiftAt(store, at)?.[0] ?? at;
    const day = startOfDay(opened);
    const taken = db.orders.filter((o) => o.store === store.slug && o.day === day).map((o) => o.number);
    const before = at > Date.now() ? 0 : Math.floor((at - opened) / MINUTE / (store.bars > 1 ? 11 : 19));

    return { day, number: Math.max(before, ...taken) + 1 };
}

/* Perjalanan pesanan */

const ride = (o: Pick<Saved, 'distance'>) => (o.distance === null ? 0 : Math.ceil(o.distance * base.settings.delivery_minutes_per_km) + 5) * MINUTE;
const payBefore = (o: Saved) => (o.paymentMethod === 'kasir' ? Date.parse(o.scheduledAt ?? o.createdAt) + 4 * base.settings.unpaid_minutes * MINUTE : Date.parse(o.createdAt) + base.settings.unpaid_minutes * MINUTE);
const litBy = (o: Pick<Saved, 'drinkCount' | 'rewardDiscount'>) => Math.max(0, o.drinkCount - (o.rewardDiscount > 0 ? 1 : 0));

function promise(db: Db, o: Saved, now: number): string {
    if (o.scheduledAt) return iso(Date.parse(o.scheduledAt) - ride(o));
    const catalog = catalogNow(db, now);
    const store = catalog.stores.find((s) => s.slug === o.store)!;
    const [, minutes] = waitRange(catalog, store, o.drinkCount, o.items.some((i) => i.kind !== 'minuman'));

    return iso(now + minutes * MINUTE);
}

function pay(db: Db, o: Saved, now: number) {
    if (o.status !== 'menunggu_bayar') return o.paymentStatus === 'lunas' ? undefined : wrongStatus(o);
    Object.assign(o, { status: 'diterima', paymentStatus: 'lunas', paidAt: iso(now), promisedAt: promise(db, o, now), touched: now });
}

/** Pesanan terjadwal dianggap sudah waktunya, supaya yang mencoba tidak menunggu jamnya. */
function dueNow(db: Db, o: Saved, now: number) {
    if (o.status !== 'diterima') wrongStatus(o);
    o.scheduledAt = null;
    o.promisedAt = promise(db, o, now);
}

const wrongStatus = (o: Saved): never => refuse(`Pesanan ${o.label} sudah berstatus ${NAMES[o.status]}. Muat ulang halaman ini.`);

function moveTo(db: Db, o: Saved, status: Status, now: number) {
    if (o.status === 'selesai') unlight(db, o);
    const at = iso(now);
    const changes: Partial<Record<Status, Partial<Saved>>> = {
        diterima: { startedAt: null }, diracik: { startedAt: o.startedAt ?? at, readyAt: null }, siap: { readyAt: o.readyAt ?? at, completedAt: null }, diantar: { completedAt: null }, selesai: { completedAt: at },
    };
    Object.assign(o, { status, touched: now, ...changes[status] });
    if (status === 'selesai') light(db, o, now);
}

function advance(db: Db, o: Saved, now: number) {
    const steps = stepsOf(o);
    const next = steps[steps.indexOf(o.status) + 1];
    if (!next || !steps.includes(o.status) || o.status === 'menunggu_bayar') return wrongStatus(o);
    moveTo(db, o, next, now);
}

function cancel(db: Db, o: Saved, reason: string, now: number) {
    if (CLOSED.includes(o.status)) return wrongStatus(o);
    Object.assign(o, { status: 'batal', cancelReason: reason, touched: now, paymentStatus: o.paymentStatus === 'lunas' && o.total > 0 ? 'perlu_dikembalikan' : o.paymentStatus });
    if (o.rewardDiscount > 0) {
        db.card.rewards++;
        db.stamps.unshift({ order: o.token, windows: 0, rewards: 1, note: 'Minuman gratis dikembalikan', at: iso(now) });
    }
}

function toggle(db: Db, o: Saved, id: number, now: number) {
    const item = o.items.find((i) => i.id === id) ?? refuse('Yang kamu cari tidak ditemukan.', 404);
    if (!QUEUE.includes(o.status)) refuse('Pesanan ini sudah tidak diracik.');
    item.done = !item.done;
    o.touched = now;
    if (o.status === 'diterima' && item.done) advance(db, o, now);
}

/* Kartu setia */

function light(db: Db, o: Saved, now: number) {
    const drinks = litBy(o);
    if (!drinks || db.stamps.some((s) => s.order === o.token && s.windows > 0)) return;
    const size = base.settings.card_windows;
    const lit = db.card.windows + drinks;
    const rewards = Math.floor(lit / size);
    Object.assign(db.card, { windows: lit % size, rewards: db.card.rewards + rewards, drinks: db.card.drinks + drinks });
    db.stamps.unshift({ order: o.token, windows: drinks, rewards, note: `${drinks} minuman`, at: iso(now) });
}

function unlight(db: Db, o: Saved) {
    const stamp = db.stamps.find((s) => s.order === o.token && s.windows > 0);
    if (!stamp) return;
    const size = base.settings.card_windows;
    const lit = Math.max(0, db.card.rewards * size + db.card.windows - stamp.windows);
    Object.assign(db.card, { windows: lit % size, rewards: Math.floor(lit / size), drinks: Math.max(0, db.card.drinks - stamp.windows) });
    db.stamps = db.stamps.filter((s) => s !== stamp);
}

const kept = (db: Db) => db.orders.filter((o) => o.status !== 'batal');
const usedVouchers = (db: Db) => base.vouchers.filter((v) => v.perMember && kept(db).filter((o) => o.voucherCode === v.code).length >= v.perMember).map((v) => v.code);

/* Barista dan teman tiruan */

/** Satu langkah bila sudah waktunya. Mengembalikan benar bila ada yang berubah. */
function robotStep(db: Db, o: Saved, now: number): boolean {
    const after = (seconds: number, work: (at: number) => void) => {
        const at = Math.max(o.touched, db.board) + seconds * SECOND;
        if (at > now) return false;
        work(at);

        return true;
    };
    const next = o.items.find((i) => !i.done);
    const finish = (at: number) => {
        next!.done = true;
        o.touched = at;
    };
    switch (o.status) {
        case 'diterima': return !isLater(o, now) && after(PACE.start, (at) => moveTo(db, o, 'diracik', at));
        case 'diracik': return next ? after(PACE.item, finish) : after(PACE.pack, (at) => moveTo(db, o, 'siap', at));
        case 'siap': return after(o.method === 'antar' ? PACE.courier : PACE.pickup, (at) => advance(db, o, at));
        case 'diantar': return after(PACE.ride, (at) => moveTo(db, o, 'selesai', at));
        default: return false;
    }
}

/** Teman tiruan untuk pesan bareng: kapan bergabung, kapan memilih (detik), dan pesanannya. */
const FRIENDS: { name: string; joins: number; picks: number; wants: [slug: string, choices: string[]][] }[] = [
    { name: 'Raka', joins: 4, picks: 11, wants: [['americano', ['panas']]] },
    { name: 'Sari', joins: 7, picks: 18, wants: [['matcha-milk', ['gula-kurang']], ['hotabak', []]] },
    { name: 'Bagas', joins: 12, picks: 25, wants: [['flotho', []]] },
];

const wish = (store: Store, [slug, choices]: [string, string[]]): ItemInput | null => {
    const product = base.products.find((p) => p.slug === slug && !store.stops.includes(p.id));

    return product ? { product: product.id, quantity: 1, options: base.groups.filter((g) => product.groups.includes(g.id)).flatMap((g) => g.options.filter((o) => o.effect && choices.includes(o.effect)).map((o) => o.id)), note: null } : null;
};

function friendsStep(party: Party, now: number): boolean {
    if (party.status !== 'terbuka') return false;
    const store = base.stores.find((s) => s.slug === party.store)!;
    let changed = false;
    FRIENDS.forEach((friend, i) => {
        const id = i + 2;
        const seconds = (now - party.created) / SECOND;
        const seat = party.members.find((m) => m.id === id);
        if (!seat && seconds >= friend.joins) {
            party.members.push({ id, name: friend.name, host: false, ready: false, me: false, items: [] });
            changed = true;
        } else if (seat && !seat.items.length && seconds >= friend.picks) {
            Object.assign(seat, { items: friend.wants.map((w) => wish(store, w)).filter((w) => w !== null), ready: true });
            changed = true;
        }
    });

    return changed;
}

/** Semua yang seharusnya sudah terjadi sejak terakhir dilihat. */
function catchUp(db: Db, now: number): boolean {
    let changed = false;
    for (const o of db.orders) {
        if (o.status === 'menunggu_bayar' && payBefore(o) < now) {
            cancel(db, o, 'Tidak dibayar sampai batas waktu', now);
            changed = true;
        }
        if (now - db.board > 6 * SECOND) while (robotStep(db, o, now)) changed = true;
    }
    for (const party of db.parties) changed = friendsStep(party, now) || changed;

    return changed;
}

/* Yang dikirim ke aplikasi */

function viewOrder(db: Db, o: Saved, now: number): Order {
    const { day, number, touched, ...rest } = o;
    const waiting = o.status === 'menunggu_bayar';

    return {
        ...rest,
        promisedAt: o.promisedAt && iso(Date.parse(o.promisedAt) + ride(o)),
        payBefore: waiting ? iso(payBefore(o)) : null,
        qr: waiting && o.paymentMethod === 'qris' ? { payload: `CONTOH, BUKAN PEMBAYARAN. Prototipe pemesanan ${o.label} sebesar ${rupiah(o.total)}`, isDemo: true } : null,
        ahead: o.status === 'diterima' ? inQueue(db, o.store, now).filter((x) => x !== o && Date.parse(x.paidAt!) < Date.parse(o.paidAt!)).length + Math.ceil(crowd(base.stores.find((s) => s.slug === o.store)!, now) / 3) : 0,
        canCancel: ['menunggu_bayar', 'diterima'].includes(o.status),
        windows: litBy(o),
    };
}

const viewParty = ({ created, members, ...party }: Party): Group => ({ ...party, members: members.map((m) => ({ ...m, total: resolveLines(base, m.items).reduce((n, l) => n + l.subtotal, 0) })) });

const toItem = (db: Db, line: Line): OrderItem => ({
    id: ++db.lastId, product: line.product.id, kind: line.product.kind, name: line.product.name, art: line.product.art, price: line.unit, quantity: line.quantity, note: line.note, person: line.person, done: false,
    options: line.options.map((o) => ({ group: base.groups.find((g) => g.options.some((x) => x.id === o.id))!.name, name: o.name, price: o.price, effect: o.effect, default: o.default })),
});

function ensureOpen(store: Store, at: number | null, now: number) {
    if (at !== null) {
        // Pembeli boleh berpikir beberapa menit sejak memilih waktunya.
        if (!slots(store, base.settings, now - 5 * MINUTE).some((d) => d.times.includes(at))) refuse('Waktu itu sudah tidak bisa dipilih. Pilih waktu lain.');
    } else if (isPaused(store, now)) refuse(`Gerai ini sedang menutup pesanan sebentar. Coba lagi pukul ${clock(store.pausedUntil!)}.`);
    else if (!openState(store, now).takesOrders) refuse(`${store.name} sedang tutup. Pilih waktu saat gerai buka.`);
}

function place(db: Db, data: PlaceOrder, now: number): Order {
    const catalog = catalogNow(db, now);
    const store = catalog.stores.find((s) => s.slug === data.store) ?? refuse('Gerai ini tidak ditemukan.');
    const at = data.scheduledAt ? Date.parse(`${data.scheduledAt.replace(' ', 'T')}:00+07:00`) : null;
    ensureOpen(store, at, now);
    const table = data.method === 'meja' ? (data.tableName ?? data.table?.split('-').pop() ?? refuse('Pilih nomor mejamu dulu.')) : null;
    const party = data.group ? (db.parties.find((p) => p.token === data.group && p.status !== 'dipesan') ?? refuse('Hanya yang membuat pesan bareng ini yang bisa membayarnya.')) : null;
    const q = quote(catalog, {
        store, method: data.method, items: data.items, voucher: catalog.vouchers.find((v) => v.code === data.voucher), useReward: data.reward, rewards: db.card.rewards,
        hasOrdered: kept(db).length > 0, usedVouchers: usedVouchers(db), place: { area: data.area, lat: data.lat, lng: data.lng }, at: at ?? now, isGroup: party !== null,
    });
    if (q.problems.length) refuse(q.problems[0]);
    if (!q.lines.length) refuse('Keranjangnya masih kosong.');
    if (data.total !== q.total) refuse(`Totalnya berubah menjadi ${rupiah(q.total)}. Periksa lagi sebelum memesan.`);

    const { day, number } = nextNumber(db, store, at ?? now);
    const delivered = data.method === 'antar';
    const order: Saved = {
        token: randomToken(40), day, number, label: `${store.name[0]}-${String(number).padStart(3, '0')}`, status: 'menunggu_bayar', method: data.method, channel: table ? 'meja' : 'web', store: store.slug,
        table, name: data.name, phone: phoneText(data.phone) || null, address: delivered ? data.address : null, area: delivered ? data.area : null, distance: q.distance, note: data.note,
        total: q.total, paymentMethod: data.payment, paymentStatus: 'belum', isGroup: party !== null, isDemo: true, itemCount: q.itemCount, drinkCount: q.drinks,
        createdAt: iso(now), scheduledAt: at === null ? null : iso(at), promisedAt: null, paidAt: null, startedAt: null, readyAt: null, completedAt: null, items: q.lines.map((l) => toItem(db, l)),
        subtotal: q.subtotal, rewardDiscount: q.rewardDiscount, voucherDiscount: q.voucherDiscount, deliveryFee: q.deliveryFee, voucherCode: q.voucherDiscount > 0 ? data.voucher : null, cancelReason: null, feedback: null, touched: now,
    };
    Object.assign(db.card, { name: data.name, phone: data.phone ?? db.card.phone });
    if (q.rewardDiscount > 0) {
        db.card.rewards--;
        db.stamps.unshift({ order: order.token, windows: 0, rewards: -1, note: 'Minuman gratis dipakai', at: iso(now) });
    }
    if (party) Object.assign(party, { status: 'dipesan', order: order.token });
    db.orders = [order, ...db.orders].slice(0, 40);
    if (order.total === 0) pay(db, order, now);

    return viewOrder(db, order, now);
}

/** Membaca atau mengubah data sekali jalan. Yang gagal di tengah tidak tersimpan. */
function run<T>(work: (db: Db, now: number) => T, saves = false): Promise<T> {
    return new Promise((resolve) => {
        const db = read<Db>('pratinjau', structuredClone(EMPTY));
        const now = Date.now();
        const moved = catchUp(db, now);
        const result = work(db, now);
        if (saves || moved) write('pratinjau', db);
        resolve(structuredClone(result));
    });
}

const change = <T>(work: (db: Db, now: number) => T) => run(work, true);
const orderIn = (db: Db, token: string) => db.orders.find((o) => o.token === token) ?? refuse('Yang kamu cari tidak ditemukan.', 404);
const partyIn = (db: Db, token: string) => db.parties.find((p) => p.token === token) ?? refuse('Yang kamu cari tidak ditemukan.', 404);
const seatIn = (party: Party) => party.members.find((m) => m.me) ?? refuse('Kamu belum ikut pesan bareng ini.', 403);
const ensureFilling = (party: Party) => party.status === 'terbuka' || refuse(party.status === 'dipesan' ? 'Pesan bareng ini sudah dipesan.' : 'Pesan bareng ini sudah dikunci untuk dibayar.');

const onOrder = (token: string, work: (db: Db, o: Saved, now: number) => void) => change((db, now) => {
    const order = orderIn(db, token);
    work(db, order, now);

    return viewOrder(db, order, now);
});
const onParty = (token: string, work: (party: Party) => void) => change((db) => {
    const party = partyIn(db, token);
    work(party);

    return viewParty(party);
});

const ACTIONS: Record<BoardAction, (db: Db, o: Saved, now: number, item: number) => void> = {
    maju: advance,
    mundur: (db, o, now) => {
        const at = stepsOf(o).indexOf(o.status);
        moveTo(db, o, at < 2 ? wrongStatus(o) : stepsOf(o)[at - 1], now);
    },
    bayar: pay,
    batal: (db, o, now) => cancel(db, o, 'Dibatalkan gerai', now),
    item: (db, o, now, item) => toggle(db, o, item, now),
};

export const mockApi: Api = {
    catalog: () => run(catalogNow),
    // Kode meja di pratinjau berbentuk "tunjungan-7".
    table: async (token) => {
        const [, slug, name] = /^(.+)-(\d+)$/.exec(token) ?? [];
        const store = base.stores.find((s) => s.slug === slug && Number(name) >= 1 && Number(name) <= s.tables) ?? refuse('Kode meja ini tidak dikenal. Minta bantuan barista.', 404);

        return { token, name, store: store.slug };
    },
    member: () => run((db) => ({ ...db.card, hasOrdered: kept(db).length > 0, usedVouchers: usedVouchers(db), stamps: db.stamps.slice(0, 12).map(({ order, ...stamp }) => stamp) })),
    orders: () => run((db, now) => db.orders.slice(0, 20).map((o) => viewOrder(db, o, now))),
    order: (token) => run((db, now) => viewOrder(db, orderIn(db, token), now)),
    place: (data) => change((db, now) => place(db, data, now)),
    payDemo: (token) => onOrder(token, pay),
    dueDemo: (token) => onOrder(token, dueNow),
    cancel: (token) => onOrder(token, (db, o, now) => {
        if (!['menunggu_bayar', 'diterima'].includes(o.status)) refuse('Pesanan ini sudah mulai diracik, jadi tidak bisa dibatalkan dari sini. Hubungi gerainya.');
        cancel(db, o, 'Dibatalkan pembeli', now);
    }),
    feedback: (token, { score }) => onOrder(token, (_, o) => {
        if (o.status !== 'selesai') refuse('Penilaian dibuka setelah pesanan selesai.');
        o.feedback = score;
    }),
    createGroup: ({ store, name, title }) => change((db, now) => {
        const party: Party = { token: randomToken(10), title: title ?? `Pesan bareng ${name}`, store, status: 'terbuka', order: null, created: now, members: [{ id: 1, name, host: true, ready: false, me: true, items: [] }] };
        db.parties = [party, ...db.parties].slice(0, 5);

        return viewParty(party);
    }),
    group: (token) => run((db) => viewParty(partyIn(db, token))),
    joinGroup: (token, name) => onParty(token, (party) => {
        ensureFilling(party);
        const seat = party.members.find((m) => m.me);
        if (seat) seat.name = name;
        else party.members.push({ id: 90, name, host: false, ready: false, me: true, items: [] });
    }),
    fillGroup: (token, items, ready) => onParty(token, (party) => {
        ensureFilling(party);
        Object.assign(seatIn(party), { items, ready: ready && items.length > 0 });
    }),
    lockGroup: (token, locked) => onParty(token, (party) => {
        if (party.status === 'dipesan') refuse('Pesan bareng ini sudah dipesan.');
        party.status = locked ? 'terkunci' : 'terbuka';
    }),
    // Semua pesanan di peramban ini boleh terlihat, jadi daftar tokennya tidak diperlukan.
    board: () => change((db, now) => {
        db.board = now;

        return { orders: db.orders.filter((o) => !CLOSED.includes(o.status)).map(({ day, number, touched, ...o }) => o).reverse(), now: iso(now) };
    }),
    act: async (token, action, item = 0) => {
        await onOrder(token, (db, o, now) => ACTIONS[action](db, o, now, item));
    },
};
