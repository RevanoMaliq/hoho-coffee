import { useSignals } from '@preact/signals-react/runtime';
import { type ReactNode, useEffect } from 'react';
import { CartBar, OrderBar, Ribbon, SiteBar, TabBar, TopBar } from './parts/chrome';
import { Racik } from './parts/Racik';
import { StoreSheet } from './parts/StorePicker';
import { Cart } from './pages/Cart';
import { Demo } from './pages/Demo';
import { Group, GroupStart } from './pages/Group';
import { Home } from './pages/Home';
import { Landing } from './pages/Landing';
import { Menu } from './pages/Menu';
import { Card, NotFound, Orders, StorePage, Stores, TableEntry } from './pages/misc';
import { Notes, Privacy } from './pages/Notes';
import { Order } from './pages/Order';
import { match, path } from './router';
import { lines } from './state/cart';
import { catalog, catalogError, productById, productBySlug, storeBySlug } from './state/catalog';
import { editing } from './state/ui';
import { Empty } from './ui/controls';
import { Toasts } from './ui/Toasts';

/** `bars`: bilah yang dipakai. Halaman depan punya bilah sendiri, halaman dua layar tanpa bilah. */
type Route = { pattern: string; title: (params: Record<string, string>) => string; view: (params: Record<string, string>) => ReactNode; bars?: 'depan' | 'tanpa' };

const ROUTES: Route[] = [
    { pattern: '/', title: () => '', view: () => <Landing />, bars: 'depan' },
    { pattern: '/pesan', title: () => 'Pesan', view: () => <Home /> },
    { pattern: '/menu', title: () => 'Menu', view: () => <Menu /> },
    { pattern: '/menu/:slug', title: (p) => productBySlug.value.get(p.slug)?.name ?? 'Menu', view: (p) => <Menu slug={p.slug} /> },
    { pattern: '/keranjang', title: () => 'Keranjang', view: () => <Cart /> },
    { pattern: '/pesanan', title: () => 'Pesanan', view: () => <Orders /> },
    { pattern: '/pesanan/:token', title: () => 'Status pesanan', view: (p) => <Order key={p.token} token={p.token} /> },
    { pattern: '/kartu', title: () => 'Kartu', view: () => <Card /> },
    { pattern: '/gerai', title: () => 'Gerai', view: () => <Stores /> },
    { pattern: '/gerai/:slug', title: (p) => storeBySlug(p.slug)?.name ?? 'Gerai', view: (p) => <StorePage slug={p.slug} /> },
    { pattern: '/m/:token', title: () => 'Meja', view: (p) => <TableEntry token={p.token} /> },
    { pattern: '/bareng', title: () => 'Pesan bareng', view: () => <GroupStart /> },
    { pattern: '/bareng/:token', title: () => 'Pesan bareng', view: (p) => <Group key={p.token} token={p.token} /> },
    { pattern: '/catatan', title: () => 'Asal data', view: () => <Notes /> },
    { pattern: '/privasi', title: () => 'Privasi', view: () => <Privacy /> },
    { pattern: '/demo', title: () => 'Dua layar', view: () => <Demo />, bars: 'tanpa' },
];

export function App() {
    useSignals();
    let found: { route: Route; params: Record<string, string> } | null = null;
    for (const route of ROUTES) {
        const params = match(route.pattern, path.value);
        if (params) {
            found = { route, params };
            break;
        }
    }
    const title = catalog.value ? found?.route.title(found.params) : '';
    useEffect(() => {
        document.title = `${title ? `${title} | ` : ''}HOHO Coffee${catalog.value?.prototype ? ' (prototipe)' : ''}`;
    }, [title]);

    if (!catalog.value) {
        return <main className="halaman"><Empty page title="Belum tersambung"><p>{catalogError.value ?? 'Menu belum bisa dimuat.'}</p><button type="button" className="tombol tombol-utama" onClick={() => location.reload()}>Coba lagi</button></Empty></main>;
    }
    const line = editing.value === null ? null : (lines.value.find((l) => l.id === editing.value) ?? null);
    // Halaman menu tidak digambar ulang saat lembar raciknya dibuka atau ditutup.
    const key = path.value.startsWith('/menu') ? '/menu' : path.value;
    const bars = found?.route.bars;

    return (
        <>
            <a className="lompat" href="#isi" onClick={(e) => { e.preventDefault(); document.getElementById('isi')?.focus(); }}>Lompat ke isi</a>
            <Ribbon />
            {bars === 'depan' ? <SiteBar /> : !bars && <TopBar />}
            <div id="isi" tabIndex={-1} key={key}>{found ? found.route.view(found.params) : <NotFound />}</div>
            {bars === 'depan' ? <OrderBar /> : !bars && <><CartBar /><TabBar /></>}
            <StoreSheet />
            <Racik product={line ? (productById.value.get(line.product) ?? null) : null} line={line} onClose={() => (editing.value = null)} />
            <Toasts />
        </>
    );
}
