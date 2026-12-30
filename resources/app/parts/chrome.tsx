import { useSignals } from '@preact/signals-react/runtime';
import { useState, type ReactNode } from 'react';
import { Icon, type IconName } from '../art/Icon';
import { Wordmark } from '../art/Mark';
import { rupiah } from '../lib/format';
import { online } from '../lib/network';
import { back, href, path } from '../router';
import { cartPath, count, groupToken, mine } from '../state/cart';
import { catalog } from '../state/catalog';
import { openNow, store } from '../state/session';
import { member } from '../state/member';
import { activeOrders } from '../state/orders';
import type { Status } from '../types';
import { ItemArt } from './Art';
import { StoreButton } from './StorePicker';

const TABS: { to: string; name: string; icon: IconName }[] = [
    { to: '/pesan', name: 'Beranda', icon: 'rumah' }, { to: '/menu', name: 'Menu', icon: 'gelas' }, { to: '/pesanan', name: 'Pesanan', icon: 'nota' }, { to: '/kartu', name: 'Kartu', icon: 'lampu' },
];
const isAt = (to: string) => path.value === to || path.value.startsWith(`${to}/`);

function Badge({ to }: { to: string }) {
    useSignals();
    const n = to === '/pesanan' ? activeOrders.value.length : to === '/kartu' ? member.value.rewards : 0;

    return n ? <i className="lencana-angka">{n}<span className="tersembunyi"> {to === '/kartu' ? 'hadiah' : 'pesanan berjalan'}</span></i> : null;
}

/** Bilah bawah di ponsel, selama memesan. Di layar lebar menjadi bilah atas. */
export function TabBar() {
    useSignals();

    return (
        <nav className="bilah-bawah" aria-label="Menu utama">
            {TABS.map((t) => (
                <a key={t.to} href={href(t.to)} aria-current={isAt(t.to) ? 'page' : undefined}><span className="bilah-ikon"><Icon name={t.icon} /><Badge to={t.to} /></span>{t.name}</a>
            ))}
        </nav>
    );
}

const CartLink = () => (
    <a className="bilah-keranjang" href={href(cartPath())} data-keranjang aria-label={`Keranjang, ${count.value} barang`}><Icon name="tas" />{count.value > 0 && <b>{count.value}</b>}</a>
);

/** Menggulir ke bagian halaman depan. Alamatnya tidak berubah, supaya tombol kembali tetap masuk akal. */
export const scrollToPart = (id: string) => document.getElementById(id)?.scrollIntoView({ behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });

/** Bilah atas halaman depan: tentang kedainya, dengan satu tombol untuk mulai memesan. */
export function SiteBar() {
    useSignals();

    return (
        <header className="bilah-atas depan">
            <a href={href('/')} className="bilah-merek" aria-label="HOHO Coffee, ke halaman depan"><Wordmark /></a>
            <nav aria-label="Menu utama">
                <a href={href('/menu')}>Menu</a>
                <button type="button" onClick={() => scrollToPart('suasana')}>Suasana</button>
                <button type="button" onClick={() => scrollToPart('cara-pesan')}>Cara pesan</button>
                <button type="button" onClick={() => scrollToPart('gerai')}>Gerai</button>
            </nav>
            <a className="bilah-menu hanya-ponsel" href={href('/menu')}>Menu</a>
            {count.value > 0 && <CartLink />}
            <a className="tombol tombol-utama hanya-lebar" href={href('/pesan')}>Pesan</a>
        </header>
    );
}

/** Di ponsel, tombol pesan halaman depan selalu di bawah ibu jari. */
export function OrderBar() {
    useSignals();
    const state = openNow.value;

    return (
        <section className="bilah-pesan" aria-label="Pesan">
            <p><strong>{store.value.name}</strong><span className={state.tone}>{state.text}</span></p>
            {count.value > 0 ? <a className="tombol tombol-utama" href={href(cartPath())}><span>Keranjang, {count.value}<i> barang</i></span></a> : <a className="tombol tombol-utama" href={href('/pesan')}>Pesan</a>}
        </section>
    );
}

/** Bilah atas selama memesan. Di ponsel hanya muncul di beranda pemesanan. */
export function TopBar() {
    useSignals();

    return (
        <header className={`bilah-atas ${path.value === '/pesan' ? 'awalan' : ''}`}>
            <a href={href('/')} className="bilah-merek" aria-label="HOHO Coffee, ke halaman depan"><Wordmark /></a>
            <nav aria-label="Menu utama">{[...TABS, { to: '/gerai', name: 'Gerai' }].map((t) => <a key={t.to} href={href(t.to)} aria-current={isAt(t.to) ? 'page' : undefined}>{t.name}<Badge to={t.to} /></a>)}</nav>
            <span className="hanya-lebar"><StoreButton /></span>
            <CartLink />
        </header>
    );
}

/** Keranjang yang mengambang di atas bilah bawah. */
export function CartBar() {
    useSignals();
    if (!count.value || path.value === '/keranjang' || path.value.startsWith('/bareng') || path.value.startsWith('/pesanan/')) return null;
    const { subtotal } = mine.value;

    return (
        <a className="bilah-isi" href={href(cartPath())} data-keranjang>
            <span className="bilah-isi-angka" key={count.value}>{count.value}</span>
            <span>{groupToken.value ? 'Bagianmu di pesan bareng' : 'Lihat keranjang'}</span>
            <b>{rupiah(subtotal)}</b>
        </a>
    );
}

const LEVEL: Record<Status, number> = { menunggu_bayar: 0.05, diterima: 0.2, diracik: 0.6, siap: 1, diantar: 1, selesai: 1, batal: 0 };

/** Pesanan yang sedang berjalan selalu terlihat di beranda. */
export function ActiveStrip() {
    useSignals();
    const order = activeOrders.value[0];
    if (!order) return null;
    const item = order.items.find((i) => i.kind === 'minuman') ?? order.items[0];
    const text = { menunggu_bayar: order.paymentMethod === 'kasir' ? 'Menunggu dibayar di kasir' : 'Menunggu pembayaran', diterima: 'Masuk antrean', diracik: 'Sedang diracik', siap: 'Siap diambil', diantar: 'Kurir di jalan', selesai: '', batal: '' }[order.status];

    return (
        <a className={`pesanan-jalan ${order.status}`} href={href(`/pesanan/${order.token}`)}>
            {item && <ItemArt item={item} level={LEVEL[order.status]} sizes="60px" />}
            <span><strong>{order.label}</strong>{text}</span>
            <Icon name="kanan" />
        </a>
    );
}

/** big: nama kedai selebar layar, untuk halaman depan. small: di ponsel cukup keterangannya, supaya halaman pesanan tidak berekor panjang. */
export function Footer({ children, big, small }: { children?: ReactNode; big?: boolean; small?: boolean }) {
    useSignals();
    const { prototype, instagram } = catalog.value;

    return (
        <footer className={`kaki ${big ? 'besar' : small ? 'ringkas' : ''}`}>
            <Wordmark />
            {children}
            <nav aria-label="Tautan lain">
                <a href={href('/menu')}>Menu</a><a href={href('/gerai')}>Gerai</a><a href={href('/bareng')}>Pesan bareng</a>{prototype && <a href={href('/demo')}>Lihat dari sisi barista</a>}<a className="tetap" href={href('/catatan')}>Asal data</a><a className="tetap" href={href('/privasi')}>Privasi</a>
                <a href={`https://www.instagram.com/${instagram}/`} target="_blank" rel="noopener">Instagram HOHO</a>
            </nav>
            {prototype && <p><strong>Prototipe independen, bukan situs resmi HOHO Coffee.</strong> Pesanan di sini tidak sampai ke gerai dan tidak ada uang yang berpindah. Gambar gerai dan menu dibuat dengan komputer, bukan foto.</p>}
            {prototype && <small>Dibuat oleh <a href="https://revanomaliq.my.id" target="_blank" rel="noopener">Revano Maliq</a> sebagai usulan untuk HOHO Coffee.</small>}
        </footer>
    );
}

/** Paling atas di setiap halaman: keterangan prototipe, dan kabar saat internetnya putus. */
export function Ribbon() {
    useSignals();
    const [shown] = useState(catalog.value.prototype);

    return (
        <>
            {shown && <aside className="pita" aria-label="Keterangan prototipe">Prototipe, bukan situs resmi HOHO Coffee. <a href={href('/catatan')}>Asal datanya</a></aside>}
            <p className="pita putus" role="status">{!online.value && 'Tidak ada internet. Menunya masih bisa dilihat.'}</p>
        </>
    );
}

/** Judul halaman. Tombol kembalinya hanya terlihat di ponsel. */
export const PageHead = ({ title, to = '/pesan', children }: { title: string; to?: string; children?: ReactNode }) => (
    <header className="judul-halaman">
        <div className="judul-baris"><button type="button" className="bulat" onClick={() => back(to)} aria-label="Kembali"><Icon name="kembali" /></button><h1>{title}</h1></div>
        {children}
    </header>
);
