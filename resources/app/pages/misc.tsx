import { useSignals } from '@preact/signals-react/runtime';
import { useEffect, useState } from 'react';
import { api } from '../api';
import { Icon } from '../art/Icon';
import { Lamps } from '../art/Lamps';
import { Picture } from '../art/Picture';
import { ShopView } from '../art/Shop';
import { blend } from '../lib/day';
import { listNames, rupiah } from '../lib/format';
import { distanceText } from '../lib/geo';
import { openState } from '../lib/hours';
import { PREVIEW } from '../lib/mode';
import { waitRange } from '../lib/pricing';
import { deviceKey, write } from '../lib/storage';
import { clock, dateText, local } from '../lib/time';
import { ItemArt } from '../parts/Art';
import { EmptyCup } from '../parts/CartPanel';
import { Footer, PageHead } from '../parts/chrome';
import { FEATURES } from '../parts/feature';
import { NearMe, StoreLine } from '../parts/StorePicker';
import { VoucherTicket } from '../parts/Vouchers';
import { absolute, go, href } from '../router';
import { catalog, now, storeBySlug } from '../state/catalog';
import { withReward } from '../state/cart';
import { loadMember, markSeen, member, seenDrinks } from '../state/member';
import { activeOrders, isOpen, loadOrders, orders } from '../state/orders';
import { chooseStore, distances, patch, storesByDistance } from '../state/session';
import { toast } from '../state/ui';
import type { Order, Store } from '../types';
import { Empty, Notice } from '../ui/controls';
import { Qr } from '../ui/Qr';
import { Sheet } from '../ui/Sheet';
import { orderAgain } from './Home';

const STATUS: Record<Order['status'], string> = { menunggu_bayar: 'Belum dibayar', diterima: 'Masuk antrean', diracik: 'Sedang diracik', siap: 'Siap', diantar: 'Di jalan', selesai: 'Selesai', batal: 'Dibatalkan' };

export function Orders() {
    useSignals();
    useEffect(() => {
        loadOrders();
    }, []);
    const past = orders.value.filter((o) => !isOpen(o));

    return (
        <main className="halaman">
            <PageHead title="Pesanan" />
            {!orders.value.length && <Empty title="Belum ada pesanan" art={<EmptyCup />}><p>Pesananmu tersimpan di ponsel ini tanpa perlu mendaftar.</p><a className="tombol tombol-utama" href={href('/menu')}>Lihat menu</a></Empty>}
            {activeOrders.value.length > 0 && <section className="tumpuk" aria-label="Sedang berjalan">{activeOrders.value.map((o) => <OrderCard key={o.token} order={o} />)}</section>}
            {past.length > 0 && <section className="tumpuk"><h2>Sebelumnya</h2>{past.map((o) => <OrderCard key={o.token} order={o} />)}</section>}
            <Footer small />
        </main>
    );
}

function OrderCard({ order }: { order: Order }) {
    useSignals();
    return (
        <article className={`kartu-pesanan ${isOpen(order) ? 'berjalan' : ''}`}>
            <a href={href(`/pesanan/${order.token}`)}>
                <span className="gelas-tumpuk">{order.items.slice(0, 3).map((i) => <ItemArt key={i.id} item={i} sizes="60px" />)}</span>
                <span><strong>{listNames(order.items.map((i) => i.name))}</strong><span>{storeBySlug(order.store)?.name}, {dateText(order.createdAt, now.value).toLowerCase()} {clock(order.createdAt)}</span><b>{rupiah(order.total)}</b></span>
                <em className={`status-kecil ${order.status}`}>{isOpen(order) && `${order.label}, `}{STATUS[order.status].toLowerCase()}</em>
            </a>
            {!isOpen(order) && <button type="button" className="tombol tombol-tipis" onClick={() => orderAgain(order)}><Icon name="ulang" size={18} />Pesan lagi</button>}
        </article>
    );
}

export function Card() {
    useSignals();
    const size = catalog.value.settings.card_windows;
    const [moving, setMoving] = useState(false);
    const m = member.value;
    const [before] = useState(seenDrinks.value);
    const fresh = Math.max(0, m.drinks - before);
    const lit = m.windows;
    const just = Array.from({ length: Math.min(fresh, lit) }, (_, i) => lit - 1 - i);
    const next = size - lit;

    useEffect(() => {
        loadMember();
        const timer = setTimeout(markSeen, 2500);
        // Kunci dari kode QR ponsel lama. Bagian setelah tanda pagar tidak pernah dikirim ke server.
        const moved = new URLSearchParams(location.hash.split('?')[1] ?? location.hash.slice(1)).get('kunci');
        if (moved && /^[a-f0-9]{64}$/.test(moved) && moved !== deviceKey()) {
            write('perangkat', moved);
            history.replaceState(history.state, '', href('/kartu'));
            loadMember();
            loadOrders();
            toast('Kartumu sudah pindah ke ponsel ini.', { tone: 'baik' });
        }

        return () => clearTimeout(timer);
    }, []);

    return (
        <main className="halaman kartu">
            <section className="kartu-muka">
                <Lamps lit={m.rewards > 0 && lit === 0 ? size : lit} total={size} just={just} title={`${lit} dari ${size} lampu menyala`} />
                <h1>{m.rewards ? `${m.rewards} minuman gratis menunggumu` : lit === 0 ? 'Nyalakan lampu pertamamu' : `${next} lampu lagi, satu minuman gratis`}</h1>
                {m.rewards > 0 && <button type="button" className="tombol tombol-utama tombol-besar" onClick={() => { withReward.value = true; go('/menu'); toast('Pilih minumannya. Potongannya otomatis di keranjang.', { tone: 'baik' }); }}>Pakai sekarang</button>}
            </section>
            <section className="blok">
                <h2>Cara kerjanya</h2>
                <p>Setiap minuman yang kamu beli menyalakan satu lampu. Setelah {size} lampu menyala, kamu dapat satu minuman gratis sampai {rupiah(catalog.value.settings.reward_max)}. Tidak perlu mendaftar, kartunya tersimpan di ponsel ini.</p>
                {m.drinks > 0 && <p>Sejauh ini kamu sudah menyalakan <strong>{m.drinks} lampu</strong>.</p>}
                {!PREVIEW && <button type="button" className="tombol tombol-tipis" onClick={() => setMoving(true)}><Icon name="qr" size={20} />Pindahkan ke ponsel lain</button>}
                {catalog.value.prototype && <p className="keterangan">Kartu setia ini usulan, bukan program resmi HOHO Coffee.</p>}
            </section>
            {m.stamps.length > 0 && <section className="blok"><h2>Catatan</h2><ul className="tagihan">{m.stamps.map((s, i) => <li key={i}><span>{s.note}<small>{dateText(s.at, now.value)} {clock(s.at)}</small></span><b>{s.windows > 0 ? `+${s.windows} lampu` : s.rewards > 0 ? `+${s.rewards} hadiah` : `${s.rewards} hadiah`}</b></li>)}</ul></section>}
            <section className="tumpuk"><h2>Voucher</h2>{catalog.value.vouchers.map((v) => <VoucherTicket key={v.code} voucher={v} />)}</section>
            <Sheet open={moving} onClose={() => setMoving(false)} title="Pindahkan kartu">
                <div className="qr-pindah"><Qr value={absolute(`/kartu${absolute('/').includes('#') ? '?' : '#'}kunci=${deviceKey()}`)} title="Kode untuk memindahkan kartu" /></div>
                <p>Pindai kode ini dengan kamera ponsel yang baru. Siapa pun yang memindainya bisa memakai kartumu, jadi jangan dibagikan.</p>
            </Sheet>
            <Footer small />
        </main>
    );
}

export function Stores() {
    useSignals();
    return (
        <main className="halaman">
            <PageHead title="Gerai" />
            <NearMe />
            <div className="kisi-gerai besar">
                {storesByDistance.value.map((s) => (
                    <article key={s.slug} className="kartu-gerai">
                        <a href={href(`/gerai/${s.slug}`)}><h2>{s.name}</h2></a>
                        <p>{s.address}</p>
                        <StoreLine target={s} />
                        <ul className="fasilitas">{s.features.map((f) => FEATURES[f] && <li key={f}><Icon name={FEATURES[f].icon} size={18} />{FEATURES[f].name}</li>)}</ul>
                        <div className="berjajar"><button type="button" className="tombol tombol-utama" onClick={() => { chooseStore(s.slug); go('/menu'); }}>Pesan dari sini</button><a className="tombol tombol-tipis" href={href(`/gerai/${s.slug}`)}>Lihat</a></div>
                    </article>
                ))}
            </div>
            <Footer small />
        </main>
    );
}

export function StorePage({ slug }: { slug: string }) {
    useSignals();
    const shop: Store | undefined = storeBySlug(slug);
    if (!shop) return <NotFound />;
    const state = openState(shop, now.value);
    const [from, to] = waitRange(catalog.value, shop, 1, false);
    const km = distances.value.get(shop.slug);
    const { weekday, minutes } = local(now.value);
    const [opens, closes] = shop.week[weekday] ?? [600, 1440];

    return (
        <main className="halaman gerai">
            {shop.slug === 'tunjungan' ? <section className="gerai-muka"><ShopView layers={blend(state.open ? minutes : opens + 40, opens, closes)} eager title="Gambar tiga dimensi gerai Tunjungan" /></section>
                : shop.features.includes('komik') && <section className="gerai-muka"><Picture name="suasana" eager /></section>}
            <PageHead title={`HOHO Coffee ${shop.name}`} to="/gerai"><p className={`status-buka ${state.tone}`}>{state.text}{km != null && `, sekitar ${distanceText(km)} darimu`}</p></PageHead>
            <div className="dua-kolom">
                <div className="kolom">
                    <section className="blok">
                        <h2>Alamat</h2>
                        <p>{shop.address}{shop.landmark && <>. {shop.landmark}.</>}</p>
                        <div className="berjajar">
                            {shop.mapsUrl && <a className="tombol tombol-tipis" href={shop.mapsUrl} target="_blank" rel="noopener"><Icon name="peta" size={20} />Petunjuk jalan</a>}
                            {shop.phone && <a className="tombol tombol-tipis" href={`https://wa.me/${shop.phone}`} target="_blank" rel="noopener"><Icon name="pesan" size={20} />{shop.phoneText}</a>}
                        </div>
                        {shop.note && <Notice>{shop.note}</Notice>}
                    </section>
                    {shop.features.length > 0 && <section className="blok"><h2>Yang ada di sini</h2><ul className="fasilitas lebar">{shop.features.map((f) => FEATURES[f] && <li key={f}><Icon name={FEATURES[f].icon} />{FEATURES[f].name}</li>)}</ul></section>}
                </div>
                <div className="kolom">
                    <section className="blok">
                        <h2>Jam buka</h2>
                        <dl className="rincian">{shop.hours.map((h) => <div key={h.days}><dt>{h.days}</dt><dd>{h.text}</dd></div>)}</dl>
                        {state.takesOrders && <p>Pesanan baru siap sekitar {from} sampai {to} menit.</p>}
                        <button type="button" className="tombol tombol-utama" onClick={() => { chooseStore(shop.slug); go('/menu'); }}>Pesan dari {shop.name}</button>
                    </section>
                    {shop.rating && <section className="blok nilai"><strong>{shop.rating.value.toLocaleString('id-ID', { minimumFractionDigits: 1 })}</strong><p>dari {shop.rating.count.toLocaleString('id-ID')} ulasan. {shop.rating.source}.</p></section>}
                    {(shop.grabUrl || shop.gofoodUrl) && <section className="blok"><h2>Lewat aplikasi lain</h2><div className="berjajar">{shop.grabUrl && <a className="tombol tombol-tipis" href={shop.grabUrl} target="_blank" rel="noopener">GrabFood</a>}{shop.gofoodUrl && <a className="tombol tombol-tipis" href={shop.gofoodUrl} target="_blank" rel="noopener">GoFood</a>}</div></section>}
                </div>
            </div>
            <Footer small />
        </main>
    );
}

/** Kode QR di meja: gerai dan nomor mejanya langsung terisi. */
export function TableEntry({ token }: { token: string }) {
    const [error, setError] = useState<string | null>(null);
    useEffect(() => {
        api.table(token).then((t) => {
            patch({ store: t.store, method: 'meja', table: { token: t.token, name: t.name, store: t.store } });
            go('/menu', { replace: true });
        }).catch((e: Error) => setError(e.message));
    }, [token]);

    return <main className="halaman">{error ? <Empty page title="Kode meja tidak dikenal"><p>{error}</p><a className="tombol tombol-utama" href={href('/menu')}>Pesan tanpa kode meja</a></Empty> : <div className="muat" aria-label="Menyiapkan meja" />}</main>;
}

export const NotFound = () => (
    <main className="halaman">
        <Empty page title="Halaman ini tidak ada"><p>Mungkin alamatnya sudah berubah atau salah ketik.</p><a className="tombol tombol-utama" href={href('/')}>Ke halaman depan</a></Empty>
    </main>
);
