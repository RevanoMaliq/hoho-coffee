import { useSignals } from '@preact/signals-react/runtime';
import { Fragment, useCallback, useEffect, useMemo, useRef, useState } from 'react';
import { Icon } from '../art/Icon';
import { optionText } from '../lib/pricing';
import { rupiah } from '../lib/format';
import { chime } from '../lib/sound';
import { clock } from '../lib/time';
import type { BoardAction, BoardData, BoardOrder, Method, Status } from '../types';
import { ItemArt } from './Art';

export type BoardSource = {
    load: () => Promise<BoardData>;
    act: (token: string, action: BoardAction, data?: { item?: number; reason?: string }) => Promise<void>;
};

const COLUMNS: { id: 'masuk' | 'diracik' | 'siap'; name: string; statuses: Status[]; empty: string }[] = [
    { id: 'masuk', name: 'Masuk', statuses: ['diterima'], empty: 'Belum ada pesanan baru' },
    { id: 'diracik', name: 'Diracik', statuses: ['diracik'], empty: 'Tidak ada yang sedang diracik' },
    { id: 'siap', name: 'Siap', statuses: ['siap', 'diantar'], empty: 'Tidak ada yang menunggu diambil' },
];
const NEXT: Partial<Record<Status, Record<Method, string>>> = {
    diterima: { ambil: 'Mulai racik', meja: 'Mulai racik', antar: 'Mulai racik' },
    diracik: { ambil: 'Siap diambil', meja: 'Siap diantar', antar: 'Siap dikirim' },
    siap: { ambil: 'Sudah diambil', meja: 'Sudah di meja', antar: 'Kurir berangkat' },
    diantar: { ambil: 'Selesai', meja: 'Selesai', antar: 'Sudah sampai' },
};
const WHERE: Record<Method, { name: string; icon: 'jalan' | 'motor' | 'meja' }> = { ambil: { name: 'Ambil', icon: 'jalan' }, meja: { name: 'Meja', icon: 'meja' }, antar: { name: 'Antar', icon: 'motor' } };

/** Lebih dari setengah jam sebelum waktunya, pesanan terjadwal belum masuk antrean. */
const isLater = (o: BoardOrder, now: number) => o.scheduledAt !== null && o.status === 'diterima' && Date.parse(o.promisedAt ?? o.scheduledAt) - now > 30 * 60_000;

function Ticket({ order, now, busy, act }: { order: BoardOrder; now: number; busy: boolean; act: (action: BoardAction, data?: { item?: number }) => void }) {
    const since = Date.parse(order.readyAt && ['siap', 'diantar'].includes(order.status) ? order.readyAt : (order.paidAt ?? order.createdAt));
    const minutes = Math.max(0, Math.floor((now - since) / 60_000));
    const late = ['diterima', 'diracik'].includes(order.status) && order.promisedAt !== null && Date.parse(order.promisedAt) < now;
    const soon = !late && ['diterima', 'diracik'].includes(order.status) && order.promisedAt !== null && Date.parse(order.promisedAt) - now < 2 * 60_000;

    return (
        <article className={`tiket-papan ${late ? 'telat' : soon ? 'mepet' : ''}`}>
            <header>
                <strong>{order.label}</strong>
                <span className="tiket-nama">{order.name}</span>
                <time>{order.scheduledAt && order.status === 'diterima' ? clock(order.scheduledAt) : `${minutes} mnt`}</time>
            </header>
            <p className="tiket-cara"><Icon name={WHERE[order.method].icon} size={18} />{order.method === 'meja' ? `Meja ${order.table ?? '?'}` : WHERE[order.method].name}{order.method === 'antar' && order.area && `, ${order.area}`}{order.isGroup && <b>Bareng</b>}</p>
            <ul>
                {order.items.map((item) => {
                    const text = optionText(item.options);
                    const can = ['diterima', 'diracik'].includes(order.status);

                    return (
                        <li key={item.id} className={item.done ? 'jadi' : ''}>
                            <button type="button" disabled={!can || busy} aria-pressed={item.done} onClick={() => act('item', { item: item.id })}>
                                <span className="mini"><ItemArt item={item} sizes="60px" /></span>
                                <span><strong>{item.quantity > 1 && <b>{item.quantity}x </b>}{item.name}</strong>{text && <em>{text}</em>}{item.note && <mark>{item.note}</mark>}{item.person && <small>{item.person}</small>}</span>
                                {can && <i>{item.done && <Icon name="centang" size={18} />}</i>}
                            </button>
                        </li>
                    );
                })}
            </ul>
            {order.note && <p className="tiket-catatan">{order.note}</p>}
            <footer>
                {order.status !== 'diterima' && <button type="button" className="bulat" disabled={busy} onClick={() => act('mundur')} aria-label={`Mundurkan ${order.label}`}><Icon name="kiri" size={20} /></button>}
                <button type="button" className="tombol tombol-utama" disabled={busy} onClick={() => act('maju')}>{NEXT[order.status]?.[order.method]}</button>
            </footer>
        </article>
    );
}

/** Minuman yang sama digabung, supaya barista bisa meracik sekaligus. */
function Batch({ orders }: { orders: BoardOrder[] }) {
    const groups = useMemo(() => {
        const map = new Map<string, { name: string; text: string; quantity: number; labels: Set<string> }>();
        for (const order of orders) {
            for (const item of order.items) {
                if (item.done) continue;
                const text = optionText(item.options);
                const key = `${item.name}|${text}`;
                const entry = map.get(key) ?? { name: item.name, text, quantity: 0, labels: new Set<string>() };
                entry.quantity += item.quantity;
                entry.labels.add(order.label);
                map.set(key, entry);
            }
        }

        return [...map.values()].filter((g) => g.labels.size > 1).sort((a, b) => b.quantity - a.quantity).slice(0, 4);
    }, [orders]);
    if (!groups.length) return null;

    return <p className="sekaligus"><b>Racik sekaligus</b>{groups.map((g) => <span key={g.name + g.text}><strong>{g.quantity}x {g.name}</strong>{g.text && ` ${g.text.toLowerCase()}`} <small>{[...g.labels].map((label, i) => <Fragment key={label}>{i > 0 && ', '}<span className="utuh">{label}</span></Fragment>)}</small></span>)}</p>;
}

type Props = { source: BoardSource; every?: number; empty?: string; sound?: boolean; onData?: (data: BoardData) => void; onError?: (message: string) => void; trigger?: unknown };

export function Board({ source, every = 4000, empty, sound = true, onData, onError, trigger }: Props) {
    useSignals();
    const [data, setData] = useState<BoardData | null>(null);
    const [now, setNow] = useState(Date.now());
    const [busy, setBusy] = useState<string | null>(null);
    const [lost, setLost] = useState(false);
    const [column, setColumn] = useState<'masuk' | 'diracik' | 'siap'>('masuk');
    const known = useRef<Set<string> | null>(null);
    const skew = useRef(0);
    const audible = useRef(sound);
    audible.current = sound;

    const load = useCallback(async () => {
        try {
            const next = await source.load();
            skew.current = Date.parse(next.now) - Date.now();
            const incoming = next.orders.filter((o) => o.status === 'diterima').map((o) => o.token);
            if (audible.current && known.current && incoming.some((t) => !known.current!.has(t))) chime('baru');
            known.current = new Set([...(known.current ?? []), ...incoming]);
            setData(next);
            setNow(Date.now() + skew.current);
            setLost(false);
            onData?.(next);
        } catch {
            setLost(true);
        }
    }, [source]);

    useEffect(() => {
        load();
        const poll = setInterval(() => !document.hidden && load(), every);
        const tick = setInterval(() => setNow(Date.now() + skew.current), 10_000);

        return () => {
            clearInterval(poll);
            clearInterval(tick);
        };
    }, [load, every, trigger]);

    // Layar tablet barista tidak boleh mati sendiri.
    useEffect(() => {
        let lock: WakeLockSentinel | null = null;
        const ask = () => !document.hidden && navigator.wakeLock?.request('screen').then((l) => (lock = l)).catch(() => undefined);
        ask();
        document.addEventListener('visibilitychange', ask);

        return () => {
            document.removeEventListener('visibilitychange', ask);
            lock?.release();
        };
    }, []);

    const act = async (order: BoardOrder, action: BoardAction, extra?: { item?: number }) => {
        setBusy(order.token);
        try {
            await source.act(order.token, action, extra);
            await load();
        } catch (error) {
            onError?.((error as Error).message);
            await load();
        }
        setBusy(null);
    };

    const orders = data?.orders ?? [];
    const unpaid = orders.filter((o) => o.status === 'menunggu_bayar');
    const later = orders.filter((o) => isLater(o, now));
    const active = orders.filter((o) => !later.includes(o));
    const inColumn = (statuses: Status[]) => active.filter((o) => statuses.includes(o.status)).sort((a, b) => Date.parse(a.scheduledAt ?? a.paidAt ?? a.createdAt) - Date.parse(b.scheduledAt ?? b.paidAt ?? b.createdAt));

    return (
        <div className="papan">
            {lost && <p className="papan-putus" role="alert">Sambungan terputus. Pesanan di layar ini mungkin belum yang terbaru.</p>}
            <Batch orders={active.filter((o) => ['diterima', 'diracik'].includes(o.status))} />
            {unpaid.length > 0 && (
                <section className="papan-bayar" aria-label="Menunggu dibayar">
                    <h2>Menunggu dibayar</h2>
                    {unpaid.map((o) => (
                        <div key={o.token}><strong>{o.label}</strong><span>{o.name}, {o.paymentMethod === 'kasir' ? 'di kasir' : 'QRIS'}</span><b>{rupiah(o.total)}</b>
                            <button type="button" className="tombol tombol-kecil" disabled={busy === o.token} onClick={() => act(o, 'bayar')}>Sudah dibayar</button></div>
                    ))}
                </section>
            )}
            <div className="papan-tab" role="tablist">
                {COLUMNS.map((c) => <button key={c.id} type="button" role="tab" aria-selected={column === c.id} onClick={() => setColumn(c.id)}>{c.name} <b>{inColumn(c.statuses).length}</b></button>)}
            </div>
            <div className="papan-kolom" data-tampil={column}>
                {COLUMNS.map((c) => {
                    const list = inColumn(c.statuses);

                    return (
                        <section key={c.id} data-kolom={c.id} aria-label={c.name}>
                            <h2>{c.name}<b>{list.length}</b></h2>
                            {list.map((o) => <Ticket key={o.token} order={o} now={now} busy={busy === o.token} act={(action, extra) => act(o, action, extra)} />)}
                            {data && !list.length && <p className="papan-kosong">{c.id === 'masuk' && empty ? empty : c.empty}</p>}
                        </section>
                    );
                })}
            </div>
            {later.length > 0 && (
                <section className="papan-nanti"><h2>Untuk nanti</h2>{later.map((o) => <p key={o.token}><b>{clock(o.scheduledAt!)}</b> {o.label} {o.name}, {o.itemCount} barang</p>)}</section>
            )}
        </div>
    );
}
