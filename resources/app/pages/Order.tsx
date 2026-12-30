import { useSignals } from '@preact/signals-react/runtime';
import { useEffect, useRef, useState } from 'react';
import { api, ApiError } from '../api';
import { Icon } from '../art/Icon';
import { rupiah } from '../lib/format';
import { optionText } from '../lib/pricing';
import { share } from '../lib/share';
import { clock, dateText, minutesUntil } from '../lib/time';
import { ItemArt } from '../parts/Art';
import { Footer } from '../parts/chrome';
import { MemoryGame } from '../parts/MemoryGame';
import { back, href } from '../router';
import { catalog, now, serverNow, storeBySlug } from '../state/catalog';
import { isOpen, orders, poke, refreshOrder, remember } from '../state/orders';
import { failed } from '../state/ui';
import type { Order as OrderType, Status } from '../types';
import { Empty, Notice, TextArea, WorkButton } from '../ui/controls';
import { Qr } from '../ui/Qr';
import { Sheet } from '../ui/Sheet';
import { orderAgain } from './Home';

const STEPS: Record<'ambil' | 'meja' | 'antar', { status: Status; name: string }[]> = {
    ambil: [{ status: 'diterima', name: 'Masuk antrean' }, { status: 'diracik', name: 'Diracik' }, { status: 'siap', name: 'Siap diambil' }],
    meja: [{ status: 'diterima', name: 'Masuk antrean' }, { status: 'diracik', name: 'Diracik' }, { status: 'siap', name: 'Diantar ke meja' }],
    antar: [{ status: 'diterima', name: 'Masuk antrean' }, { status: 'diracik', name: 'Diracik' }, { status: 'siap', name: 'Menunggu kurir' }, { status: 'diantar', name: 'Di jalan' }],
};
const RANK: Status[] = ['menunggu_bayar', 'diterima', 'diracik', 'siap', 'diantar', 'selesai'];

const isLater = (o: OrderType) => o.status === 'diterima' && o.scheduledAt !== null && Date.parse(o.scheduledAt) - now.value > 30 * 60_000;

function headline(o: OrderType): [string, string] {
    const left = minutesUntil(o.promisedAt, now.value);
    const eta = left === null ? '' : left > 0 ? `sekitar ${left} menit lagi` : 'sebentar lagi';
    const arrives = o.method === 'antar' ? 'Sampai' : 'Siap';
    switch (o.status) {
        case 'menunggu_bayar': return o.paymentMethod === 'kasir' ? ['Bayar di kasir', `Sebut nomor ${o.label}. Pesananmu diracik setelah dibayar.`] : ['Tinggal bayar', 'Pesananmu masuk antrean begitu pembayaran diterima.'];
        case 'diterima': return isLater(o) ? [`Dijadwalkan ${dateText(o.scheduledAt!, now.value).toLowerCase()} pukul ${clock(o.scheduledAt!)}`, 'Diracik mendekati waktunya supaya tetap segar.'] : ['Masuk antrean', `${o.ahead ? `${o.ahead} pesanan lagi di depanmu. ` : 'Giliranmu berikutnya. '}${arrives} ${eta}.`];
        case 'diracik': return ['Sedang diracik', `${arrives} ${eta}.`];
        case 'siap': return o.method === 'meja' ? ['Sedang dibawa ke mejamu', `Meja ${o.table}. Tunggu di tempat ya.`] : o.method === 'antar' ? ['Menunggu kurir', 'Minumanmu sudah jadi dan sedang dikemas.'] : ['Siap diambil', 'Sebut nomor ini di tempat ambil.'];
        case 'diantar': return ['Kurir di jalan', `Menuju ${o.address ?? 'alamatmu'}. Sampai ${eta}.`];
        case 'selesai': return ['Selamat menikmati', o.windows ? `${o.windows} lampu baru menyala di kartumu.` : 'Terima kasih sudah mampir.'];
        case 'batal': return ['Pesanan dibatalkan', o.cancelReason ?? 'Pesanan ini tidak dilanjutkan.'];
    }
}

/** Gelas terisi mengikuti kemajuan sungguhan: jumlah minuman yang sudah dicentang barista dan waktu yang berjalan. */
function fillLevel(o: OrderType): number {
    if (o.status === 'menunggu_bayar') return 0.04;
    if (o.status === 'diterima') return 0.16;
    if (o.status !== 'diracik') return o.status === 'batal' ? 0 : 1;
    const done = o.items.filter((i) => i.done).length / Math.max(1, o.items.length);
    const started = o.startedAt ? Date.parse(o.startedAt) : now.value;
    const promised = o.promisedAt ? Date.parse(o.promisedAt) : started + 6 * 60_000;
    const time = Math.min(1, Math.max(0, (now.value - started) / Math.max(60_000, promised - started)));

    return 0.3 + 0.6 * Math.max(done, time * 0.85);
}

function Pay({ order }: { order: OrderType }) {
    const [busy, setBusy] = useState(false);
    const [, tick] = useState(0);
    useEffect(() => {
        const timer = setInterval(() => tick((n) => n + 1), 1000);

        return () => clearInterval(timer);
    }, []);
    const left = order.payBefore ? Math.max(0, Date.parse(order.payBefore) - serverNow()) : 0;
    const pay = async () => {
        setBusy(true);
        try {
            remember(await api.payDemo(order.token));
        } catch (e) {
            failed(e);
        }
        setBusy(false);
    };
    const time = `${Math.floor(left / 60_000)}.${String(Math.floor((left % 60_000) / 1000)).padStart(2, '0')}`;

    return (
        <section className="blok bayar-sekarang">
            {order.qr ? (
                <>
                    <div className="qris"><Qr value={order.qr.payload} title={order.qr.isDemo ? 'Kode QR contoh, tidak bisa dibayar' : 'Kode QRIS'} />{order.qr.isDemo && <span>CONTOH</span>}</div>
                    <p className="qris-nilai"><strong>{rupiah(order.total)}</strong><span>Bayar dalam {time}</span></p>
                    {order.qr.isDemo && <Notice tone="awas">Kode ini contoh dan tidak bisa dibayar. Di situs resmi, QRIS dari penyedia pembayaran tampil di sini.</Notice>}
                </>
            ) : <p className="qris-nilai"><strong>{rupiah(order.total)}</strong><span>Bayar di kasir sebelum {order.payBefore && clock(order.payBefore)}</span></p>}
            {order.isDemo && <WorkButton className="tombol-utama" busy={busy} onClick={pay}>Anggap sudah dibayar</WorkButton>}
        </section>
    );
}

/** Di prototipe, orang yang mencoba tidak perlu menunggu sampai jam pesanannya. */
function Due({ order }: { order: OrderType }) {
    const [busy, setBusy] = useState(false);
    const due = async () => {
        setBusy(true);
        try {
            remember(await api.dueDemo(order.token));
        } catch (e) {
            failed(e);
        }
        setBusy(false);
    };

    return (
        <section className="blok">
            <p>Karena ini contoh, kamu tidak perlu menunggu sampai pukul {clock(order.scheduledAt!)}.</p>
            <WorkButton className="tombol-utama" busy={busy} onClick={due}>Anggap sudah waktunya</WorkButton>
        </section>
    );
}

function Feedback({ order }: { order: OrderType }) {
    useSignals();
    const [score, setScore] = useState<number | null>(order.feedback);
    const [tags, setTags] = useState<string[]>([]);
    const [message, setMessage] = useState('');
    const [sent, setSent] = useState(order.feedback !== null);
    const [busy, setBusy] = useState(false);
    const shop = storeBySlug(order.store);
    const TAGS = { rasa: 'Rasa', cepat: 'Kecepatan', ramah: 'Keramahan', tempat: 'Tempat', kemasan: 'Kemasan', aplikasi: 'Cara pesan' };

    return (
        <section className="blok pendapat">
            <h2>{sent ? 'Terima kasih' : 'Bagaimana pesananmu?'}</h2>
            {sent ? <p>Pendapatmu diteruskan ke pengelola {shop?.name}.</p> : (
                <>
                    <div className="wajah" role="group" aria-label="Penilaian">
                        {([[1, 'Kurang', 'M8 16c2-2.500 6-2.500 8 0'], [2, 'Lumayan', 'M8 15h8'], [3, 'Enak', 'M7.500 14c2 3 7 3 9 0']] as const).map(([value, name, mouth]) => (
                            <button key={value} type="button" aria-pressed={score === value} onClick={() => setScore(value)}>
                                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10" /><path d={`M8.500 9.500v.6M15.500 9.500v.6${mouth}`} /></svg>{name}
                            </button>
                        ))}
                    </div>
                    {score !== null && (
                        <>
                            <div className="kata-cepat">{Object.entries(TAGS).map(([key, name]) => <button key={key} type="button" aria-pressed={tags.includes(key)} onClick={() => setTags(tags.includes(key) ? tags.filter((t) => t !== key) : [...tags, key])}>{name}</button>)}</div>
                            <TextArea label="Ada yang mau disampaikan? (boleh kosong)" max={500} value={message} onChange={setMessage} />
                            <WorkButton className="tombol-utama" busy={busy} onClick={async () => {
                                setBusy(true);
                                try {
                                    remember(await api.feedback(order.token, { score, tags, message: message.trim() || null }));
                                    setSent(true);
                                } catch (e) {
                                    failed(e);
                                }
                                setBusy(false);
                            }}>Kirim</WorkButton>
                        </>
                    )}
                </>
            )}
            {shop?.mapsUrl && <a className="tautan-tambah" href={shop.mapsUrl} target="_blank" rel="noopener"><Icon name="bintang" size={20} />Tulis ulasan di Google Maps</a>}
        </section>
    );
}

/** Tagihan pesan bareng: potongan dan ongkir dibagi menurut besarnya belanja masing-masing. */
export function splitBill(order: Pick<OrderType, 'items' | 'subtotal' | 'total'>): { name: string; amount: number }[] {
    const sums = new Map<string, number>();
    for (const item of order.items) sums.set(item.person ?? 'Lainnya', (sums.get(item.person ?? 'Lainnya') ?? 0) + item.price * item.quantity);
    const rows = [...sums].map(([name, sum]) => ({ name, amount: Math.round((sum / Math.max(1, order.subtotal)) * order.total) }));
    if (rows.length) rows[0].amount += order.total - rows.reduce((n, r) => n + r.amount, 0);

    return rows;
}

function Split({ order }: { order: OrderType }) {
    const rows = splitBill(order);
    const text = [`Tagihan ${order.label} HOHO Coffee`, ...rows.map((r) => `${r.name}: ${rupiah(r.amount)}`), `Total: ${rupiah(order.total)}`].join('\n');

    return (
        <section className="blok">
            <h2>Bagi tagihan</h2>
            <ul className="tagihan">{rows.map((r) => <li key={r.name}><span>{r.name}</span><b>{rupiah(r.amount)}</b></li>)}</ul>
            <button type="button" className="tombol tombol-tipis" onClick={() => share({ text }, 'Tagihan tersalin.')}><Icon name="bagikan" size={20} />Bagikan tagihan</button>
        </section>
    );
}

function Bell() {
    const [state, setState] = useState('Notification' in window ? Notification.permission : 'denied');
    if (state !== 'default') return null;

    return <button type="button" className="tombol tombol-tipis" onClick={() => Notification.requestPermission().then(setState)}><Icon name="lonceng" size={20} />Kabari kalau sudah siap</button>;
}

export function Order({ token }: { token: string }) {
    useSignals();
    const order = orders.value.find((o) => o.token === token);
    const [missing, setMissing] = useState<string | null>(null);
    const [asking, setAsking] = useState(false);
    const [busy, setBusy] = useState(false);

    useEffect(() => {
        refreshOrder(token).catch((e) => !order && setMissing(e instanceof ApiError && e.status === 404 ? 'Pesanan ini tidak ditemukan. Mungkin tautannya terpotong.' : (e as Error).message));
    }, [token]);

    // Gelas dan nomornya ada di paling atas. Saat mulai diracik tidak digeser, karena pembeli mungkin sedang bermain.
    const seen = useRef(order?.status);
    useEffect(() => {
        if (seen.current && order && seen.current !== order.status && order.status !== 'diracik') window.scrollTo({ top: 0, behavior: 'smooth' });
        seen.current = order?.status;
    }, [order?.status]);

    if (!order) return <main className="halaman">{missing ? <Empty page title="Pesanan tidak ketemu"><p>{missing}</p><a className="tombol tombol-tipis" href={href('/pesanan')}>Pesanan saya</a></Empty> : <div className="muat" aria-label="Memuat pesanan" />}</main>;

    const [title, text] = headline(order);
    const shop = storeBySlug(order.store);
    const drink = order.items.find((i) => i.kind === 'minuman' && !i.done) ?? order.items.find((i) => i.kind === 'minuman') ?? order.items[0];
    const rank = RANK.indexOf(order.status);
    const cancel = async () => {
        setBusy(true);
        try {
            remember(await api.cancel(order.token));
            setAsking(false);
        } catch (e) {
            failed(e);
            poke(order.token);
        }
        setBusy(false);
    };

    return (
        <main className={`halaman pesanan status-${order.status}`}>
            <section className="status">
                <button type="button" className="bulat" onClick={() => back('/pesanan')} aria-label="Kembali"><Icon name="kembali" /></button>
                <div className="status-gelas">{drink && <ItemArt item={drink} level={fillLevel(order)} name={order.name.split(' ')[0].slice(0, 11)} sizes="(min-width: 1000px) 300px, 60vw" title={drink.name} eager />}</div>
                <div className="status-teks" aria-live="polite">
                    <p className="nomor">{order.label}</p>
                    <h1>{title}</h1>
                    <p>{text}</p>
                </div>
                {isOpen(order) && order.status !== 'menunggu_bayar' && (
                    <ol className="langkah">{STEPS[order.method].map((s) => {
                        const at = RANK.indexOf(s.status);

                        return <li key={s.status} className={rank > at ? 'lewat' : rank === at ? 'kini' : ''} aria-current={rank === at ? 'step' : undefined}><i>{rank > at && <Icon name="centang" size={16} />}</i>{s.name}</li>;
                    })}</ol>
                )}
            </section>
            <div className="dua-kolom">
                <div className="kolom">
                    {order.status === 'menunggu_bayar' && <Pay order={order} />}
                    {order.status === 'selesai' && <a className="tombol tombol-utama tombol-besar" href={href('/kartu')}>Lihat lampu yang menyala</a>}
                    {order.isDemo && isLater(order) && <Due order={order} />}
                    {(['diterima', 'diracik'].includes(order.status) || (order.method === 'antar' && order.status === 'siap')) && !isLater(order) && <Bell />}
                    {order.status === 'selesai' && <Feedback order={order} />}
                    {['diterima', 'diracik'].includes(order.status) && !isLater(order) && <MemoryGame />}
                </div>
                <div className="kolom">
                    <section className="blok">
                        <h2>Isi pesanan</h2>
                        <ul className="isi-pesanan">{order.items.map((item) => (
                            <li key={item.id} className={item.done ? 'jadi' : ''}>
                                <span className="mini"><ItemArt item={item} sizes="60px" /></span>
                                <span><strong>{item.quantity}x {item.name}</strong>{optionText(item.options) && <span>{optionText(item.options)}</span>}{item.note && <span className="kutipan">{item.note}</span>}{item.person && <small>{item.person}</small>}</span>
                                <b>{rupiah(item.price * item.quantity)}</b>
                            </li>
                        ))}</ul>
                        <dl className="rincian">
                            {order.rewardDiscount > 0 && <div className="hemat"><dt>Minuman gratis</dt><dd>−{rupiah(order.rewardDiscount)}</dd></div>}
                            {order.voucherDiscount > 0 && <div className="hemat"><dt>Voucher {order.voucherCode}</dt><dd>−{rupiah(order.voucherDiscount)}</dd></div>}
                            {order.deliveryFee > 0 && <div><dt>Ongkir</dt><dd>{rupiah(order.deliveryFee)}</dd></div>}
                            <div className="total"><dt>Total</dt><dd>{rupiah(order.total)}</dd></div>
                        </dl>
                        <p className="keterangan">{order.paymentMethod === 'qris' ? 'QRIS' : 'Di kasir'}, dipesan {dateText(order.createdAt, now.value).toLowerCase()} pukul {clock(order.createdAt)}.</p>
                    </section>
                    {order.isGroup && <Split order={order} />}
                    {shop && (
                        <section className="blok">
                            <h2>{order.method === 'antar' ? `Dikirim dari ${shop.name}` : order.method === 'meja' ? `${shop.name}, meja ${order.table}` : `Ambil di ${shop.name}`}</h2>
                            <p>{order.method === 'antar' ? order.address : shop.address}</p>
                            <div className="berjajar">
                                {order.method !== 'antar' && shop.mapsUrl && <a className="tombol tombol-tipis" href={shop.mapsUrl} target="_blank" rel="noopener"><Icon name="peta" size={20} />Petunjuk jalan</a>}
                                {!catalog.value.prototype && shop.phone && <a className="tombol tombol-tipis" href={`https://wa.me/${shop.phone}?text=${encodeURIComponent(`Halo, saya mau tanya soal pesanan ${order.label}.`)}`} target="_blank" rel="noopener"><Icon name="pesan" size={20} />WhatsApp gerai</a>}
                            </div>
                        </section>
                    )}
                    <div className="berjajar">
                        {!isOpen(order) && <button type="button" className="tombol tombol-tipis" onClick={() => orderAgain(order)}><Icon name="ulang" size={20} />Pesan lagi</button>}
                        {order.canCancel && <button type="button" className="tombol tombol-teks" onClick={() => setAsking(true)}>Batalkan pesanan</button>}
                    </div>
                    {order.isDemo && isOpen(order) && order.status !== 'menunggu_bayar' && <Notice>Pesanan contoh, tidak sampai ke gerai. Baristanya tiruan dan jauh lebih cepat dari aslinya. Mau meraciknya sendiri? Buka <a href={href('/demo')}>layar barista</a>.</Notice>}
                </div>
            </div>
            <Sheet open={asking} onClose={() => setAsking(false)} title="Batalkan pesanan?" footer={<div className="berjajar penuh"><button type="button" className="tombol tombol-tipis" onClick={() => setAsking(false)}>Tidak jadi</button><WorkButton className="tombol-utama" busy={busy} onClick={cancel}>Ya, batalkan</WorkButton></div>}>
                <p>{order.paymentStatus === 'lunas' && order.total > 0 ? 'Uangmu dikembalikan oleh gerai.' : 'Pesanan ini belum dibayar, jadi tidak ada yang perlu dikembalikan.'}</p>
            </Sheet>
            <Footer small />
        </main>
    );
}
