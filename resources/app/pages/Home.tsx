import { useSignals } from '@preact/signals-react/runtime';
import { useState } from 'react';
import { Icon } from '../art/Icon';
import { Lamps } from '../art/Lamps';
import { Picture } from '../art/Picture';
import { ShopView } from '../art/Shop';
import { blend, greeting } from '../lib/day';
import { listNames, rupiah } from '../lib/format';
import { waitRange } from '../lib/pricing';
import { local } from '../lib/time';
import { ItemArt } from '../parts/Art';
import { ActiveStrip, Footer } from '../parts/chrome';
import { ProductTile } from '../parts/Product';
import { MethodSwitch, StoreButton } from '../parts/StorePicker';
import { TasteFinder } from '../parts/TasteFinder';
import { VoucherTicket } from '../parts/Vouchers';
import { go, href } from '../router';
import { groupToken, refill } from '../state/cart';
import { catalog, now } from '../state/catalog';
import { member } from '../state/member';
import { pastOrders } from '../state/orders';
import { METHODS, openNow, session, store } from '../state/session';
import { toast } from '../state/ui';
import type { Order } from '../types';

/** Pesan lagi dengan sekali tekan: langsung ke keranjang, tidak mengulang dari menu. */
export function orderAgain(order: Order) {
    const missing = refill(order.items);
    if (missing) toast(`${missing} menu sudah tidak ada, jadi dilewati.`);
    go('/keranjang');
}

function Again() {
    useSignals();
    const seen = new Set<string>();
    const unique = pastOrders.value.filter((o) => {
        const key = o.items.map((i) => `${i.product}${i.options.map((x) => x.name)}`).join();

        return !seen.has(key) && seen.add(key);
    }).slice(0, 5);
    if (!unique.length) return null;

    return (
        <section className="bagian" aria-labelledby="lagi">
            <h2 id="lagi">Pesan lagi</h2>
            <div className="geser-samping">
                {unique.map((order) => (
                    <button type="button" key={order.token} className="kartu-lagi" onClick={() => orderAgain(order)}>
                        <span className="gelas-tumpuk">{order.items.slice(0, 3).map((item) => <ItemArt key={item.id} item={item} sizes="60px" />)}</span>
                        <span><strong>{listNames(order.items.map((i) => i.name))}</strong>{rupiah(order.subtotal)}</span>
                    </button>
                ))}
            </div>
        </section>
    );
}

/** Gambar di samping awal pemesanan: gerai Tunjungan menurut jamnya, atau meja kafe untuk gerai lain. */
function Side() {
    useSignals();
    const shop = store.value;
    const { weekday, minutes } = local(now.value);
    const [opens, closes] = shop.week[weekday] ?? [600, 1440];

    return (
        <div className="awalan-gambar hanya-lebar">
            {shop.slug === 'tunjungan' ? <ShopView layers={blend(openNow.value.open ? minutes : opens + 40, opens, closes)} shape="tegak" sizes="460px" title="Gambar tiga dimensi gerai Tunjungan" /> : <Picture name="suasana" shape="tegak" sizes="460px" />}
        </div>
    );
}

/** Awal pemesanan: cara menerima, gerai, lalu menu. */
export function Home() {
    useSignals();
    const [from, to] = waitRange(catalog.value, store.value, 1, false);
    const state = openNow.value;
    const first = member.value.name?.split(' ')[0];
    const [picked] = useState(() => catalog.value.products.filter((p) => p.favorite));
    const size = catalog.value.settings.card_windows;
    const { rewards, windows } = member.value;
    const announcements = catalog.value.announcements.filter((a) => !a.store || a.store === store.value.slug);

    return (
        <main className="beranda">
            <section className="awalan-pesan" aria-label="Mulai memesan">
                <Side />
                <div className="mulai">
                    <h1>{first ? `${first}, mau` : 'Mau'} minum apa {greeting(local(now.value).hour)} ini?</h1>
                    <MethodSwitch large />
                    <StoreButton plain />
                    <a className="tombol tombol-utama tombol-besar" href={href('/menu')}>
                        <span>{state.takesOrders ? 'Pilih menu' : 'Pilih menu untuk nanti'}</span>
                        {state.takesOrders && <small>siap {from} sampai {to} menit</small>}
                    </a>
                    <p className="mulai-petunjuk">{METHODS[session.value.method].hint}.</p>
                    <ActiveStrip />
                    {announcements.map((a) => <p key={a.id} className="pengumuman"><Icon name="lonceng" size={20} />{a.message}</p>)}
                </div>
            </section>

            <Again />

            <section className="bagian" aria-labelledby="sering">
                <header className="bagian-judul"><h2 id="sering">Sering disebut pengunjung</h2><a href={href('/menu')}>Semua menu</a></header>
                <div className="geser-samping">{picked.map((p, i) => <ProductTile key={p.id} product={p} eager={i < 2} />)}</div>
            </section>

            <TasteFinder />

            <a className="lampu-ringkas" href={href('/kartu')}>
                <Lamps lit={rewards && !windows ? size : windows} total={size} />
                <span>
                    <strong>{rewards ? `${rewards} minuman gratis menunggumu` : windows ? `${size - windows} lampu lagi, satu minuman gratis` : 'Satu minuman, satu lampu'}</strong>
                    {rewards ? 'Pakai di keranjang kapan saja.' : `Setelah ${size} lampu menyala, minuman berikutnya gratis.`}
                </span>
            </a>

            {catalog.value.vouchers.length > 0 && (
                <section className="bagian" aria-labelledby="voucher">
                    <h2 id="voucher">Voucher</h2>
                    <div className="kisi-tiket">{catalog.value.vouchers.map((v) => <VoucherTicket key={v.code} voucher={v} />)}</div>
                </section>
            )}

            <section className="ajak-bareng" aria-labelledby="bareng">
                <h2 id="bareng">Pesan untuk banyak orang?</h2>
                <p>Bagikan satu tautan. Semua memilih dari ponselnya sendiri, dan tagihannya terbagi per orang.</p>
                <a className="tombol tombol-tipis" href={href(groupToken.value ? `/bareng/${groupToken.value}` : '/bareng')}><Icon name="orang" size={20} />{groupToken.value ? 'Buka pesan bareng' : 'Mulai pesan bareng'}</a>
            </section>
            <Footer />
        </main>
    );
}
