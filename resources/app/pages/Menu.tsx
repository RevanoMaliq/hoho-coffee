import { useSignals } from '@preact/signals-react/runtime';
import { useEffect, useMemo, useRef, useState } from 'react';
import { Icon } from '../art/Icon';
import { matches } from '../lib/search';
import { CartPanel } from '../parts/CartPanel';
import { isSoldOut, ProductRow } from '../parts/Product';
import { Racik } from '../parts/Racik';
import { StoreButton } from '../parts/StorePicker';
import { back, href, query } from '../router';
import { group, groupToken } from '../state/cart';
import { catalog, productBySlug, searchIndex } from '../state/catalog';
import { openNow, session, store } from '../state/session';
import type { Product } from '../types';
import { Empty, Notice } from '../ui/controls';

const FILTERS: { id: string; name: string; test: (p: Product) => boolean }[] = [
    { id: 'tanpa-kopi', name: 'Tanpa kopi', test: (p) => p.kind === 'minuman' && p.tags.includes('tanpa-kopi') },
    { id: 'segar', name: 'Segar', test: (p) => (p.taste?.segar ?? 0) >= 4 },
    { id: 'creamy', name: 'Creamy', test: (p) => (p.taste?.susu ?? 0) >= 4 },
    { id: 'kuat', name: 'Kopi kuat', test: (p) => (p.taste?.kopi ?? 0) >= 3 },
    { id: 'hemat', name: 'Sampai Rp20 ribu', test: (p) => p.price <= 20_000 },
    { id: 'panas', name: 'Bisa panas', test: (p) => catalog.value.groups.some((g) => g.slug === 'suhu' && p.groups.includes(g.id)) },
];

export function Menu({ slug }: { slug?: string }) {
    useSignals();
    const [search, setSearch] = useState('');
    const [filters, setFilters] = useState<string[]>([]);
    const [active, setActive] = useState<number | null>(null);
    const rail = useRef<HTMLElement>(null);
    const jumping = useRef(0);
    const product = slug ? (productBySlug.value.get(slug) ?? null) : null;
    // Racikan yang dibawa dari halaman depan, ditulis di alamat sebagai "?pilih=3.12".
    const picked = query.value.get('pilih') ?? '';
    const preset = useMemo(() => picked.split('.').map(Number).filter(Boolean), [picked]);

    const shown = useMemo(() => catalog.value.products.filter((p) => (!search.trim() || matches(searchIndex.value.get(p.id) ?? '', search)) && filters.every((f) => FILTERS.find((x) => x.id === f)!.test(p))), [catalog.value, search, filters]);
    const sections = catalog.value.categories.map((c) => ({ ...c, products: shown.filter((p) => p.category === c.id).sort((a, b) => Number(isSoldOut(a)) - Number(isSoldOut(b))) })).filter((s) => s.products.length);
    const current = active ?? sections[0]?.id;

    // Rel kategori mengikuti bagian yang sedang terlihat.
    useEffect(() => {
        const update = () => {
            if (Date.now() < jumping.current) return;
            const line = innerHeight * 0.32;
            const inView = [...document.querySelectorAll<HTMLElement>('[data-kategori]')].filter((n) => n.getBoundingClientRect().top <= line).pop();
            setActive(inView ? Number(inView.dataset.kategori) : null);
        };
        addEventListener('scroll', update, { passive: true });

        return () => removeEventListener('scroll', update);
    }, []);
    useEffect(() => {
        const node = rail.current?.querySelector<HTMLElement>('[aria-current="true"]');
        const box = rail.current;
        if (node && box) box.scrollTo({ left: node.offsetLeft - box.clientWidth / 2 + node.clientWidth / 2, top: node.offsetTop - box.clientHeight / 2 + node.clientHeight / 2, behavior: 'smooth' });
    }, [current]);

    const jump = (id: number, behavior: ScrollBehavior = matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth') => {
        const node = document.querySelector<HTMLElement>(`[data-kategori="${id}"]`);
        if (!node) return;
        jumping.current = Date.now() + 700;
        setActive(id);
        const top = node.getBoundingClientRect().top + scrollY - (document.querySelector('.menu-atas')?.getBoundingClientRect().height ?? 0) - (document.querySelector('.bilah-atas')?.getBoundingClientRect().height ?? 0) - 8;
        scrollTo({ top, behavior });
    };
    // Tautan langsung ke satu jenis menu, misalnya "/menu?bagian=camilan".
    useEffect(() => {
        const wanted = catalog.value.categories.find((c) => c.slug === query.value.get('bagian'));
        if (wanted) jump(wanted.id, 'instant');
    }, []);

    return (
        <main className="menu">
            <h1 className="tersembunyi">Menu HOHO Coffee {store.value.name}</h1>
            <div className="menu-atas">
                <StoreButton />
                <div className="menu-cari">
                    <label className="cari"><Icon name="cari" size={20} /><span className="tersembunyi">Cari menu</span><input type="search" placeholder="Cari kopi, matcha, camilan" value={search} onChange={(e) => setSearch(e.currentTarget.value)} enterKeyHint="search" /></label>
                    <div className="saring" role="group" aria-label="Saring menu">
                        {FILTERS.map((f) => <button key={f.id} type="button" aria-pressed={filters.includes(f.id)} onClick={() => setFilters(filters.includes(f.id) ? filters.filter((x) => x !== f.id) : [...filters, f.id])}>{f.name}</button>)}
                    </div>
                </div>
            </div>
            <div className="menu-badan">
                <nav className="rel" aria-label="Jenis menu" ref={rail}>
                    {catalog.value.categories.filter((c) => catalog.value.products.some((p) => p.category === c.id)).map((c) => (
                        <button key={c.id} type="button" aria-current={current === c.id} disabled={!sections.some((s) => s.id === c.id)} onClick={() => jump(c.id)}>{c.name}</button>
                    ))}
                </nav>
                <div className="menu-daftar">
                    {!openNow.value.takesOrders && <Notice icon="jam" tone="awas">{store.value.name}: {openNow.value.text.toLowerCase()}. Kamu tetap bisa memesan untuk nanti.</Notice>}
                    {groupToken.value && group.value && <Notice icon="orang" tone="baik">Kamu sedang mengisi bagianmu di {group.value.title}. <a href={href(`/bareng/${groupToken.value}`)}>Lihat bersama</a></Notice>}
                    {session.value.table && session.value.method === 'meja' && <Notice icon="meja" tone="baik">Pesanan diantar ke meja {session.value.table.name} di {store.value.name}.</Notice>}
                    {sections.map((s, at) => (
                        <section key={s.id} data-kategori={s.id} aria-labelledby={`k${s.id}`}>
                            <h2 id={`k${s.id}`}>{s.name}</h2>
                            <div className="daftar-menu">{s.products.map((p, i) => <ProductRow key={p.id} product={p} eager={at === 0 && i < 4} sizes="(min-width: 1000px) 250px, (min-width: 640px) 30vw, 46vw" />)}</div>
                        </section>
                    ))}
                    {!sections.length && <Empty title="Belum ketemu"><p>Coba kata lain, atau lepas saringannya.</p><button type="button" className="tombol tombol-tipis" onClick={() => { setSearch(''); setFilters([]); }}>Tampilkan semua</button></Empty>}
                    {sections.length > 0 && <p className="keterangan">{catalog.value.settings.price_note} <a href={href('/catatan')}>Asal data</a></p>}
                </div>
                <CartPanel />
            </div>
            <Racik product={product} preset={preset} history={false} onClose={() => back('/menu')} />
        </main>
    );
}

