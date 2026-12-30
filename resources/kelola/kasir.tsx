import { useSignals } from '@preact/signals-react/runtime';
import { useEffect, useMemo, useRef, useState } from 'react';
import { createRoot } from 'react-dom/client';
import { Icon } from '../app/art/Icon';
import { isMobile, rupiah } from '../app/lib/format';
import { optionText, resolveOptions, unitPrice } from '../app/lib/pricing';
import { matches } from '../app/lib/search';
import { ProductArt } from '../app/parts/Art';
import { catalog, embedded, groupsOf, searchIndex } from '../app/state/catalog';
import type { Option, Product } from '../app/types';
import { Choices, Field, Stepper, WorkButton } from '../app/ui/controls';
import { kabari, kirim } from './bantu';

type Baris = { key: number; product: Product; options: Option[]; quantity: number; note: string };
type Hasil = { token: string; label: string; total: number; print: string; member: string | null };

let next = 1;
const UANG = [20_000, 50_000, 100_000];

function Kasir({ url, slug, tables }: { url: string; slug: string; tables: string[] }) {
    useSignals();
    const [category, setCategory] = useState<number | null>(null);
    const [query, setQuery] = useState('');
    const [lines, setLines] = useState<Baris[]>([]);
    const [open, setOpen] = useState<number | null>(null);
    const [method, setMethod] = useState<'ambil' | 'meja'>('ambil');
    const [table, setTable] = useState('');
    const [name, setName] = useState('');
    const [phone, setPhone] = useState('');
    const [cash, setCash] = useState<number | null>(null);
    const [busy, setBusy] = useState(false);
    const search = useRef<HTMLInputElement>(null);
    const note = useRef<HTMLDivElement>(null);
    const [noteSeen, setNoteSeen] = useState(false);

    const store = catalog.value.stores.find((s) => s.slug === slug)!;
    const groupName = useMemo(() => new Map(catalog.value.groups.flatMap((g) => g.options.map((o) => [o.id, g.name] as const))), []);
    const text = (options: Option[]) => optionText(options, (i) => groupName.get(options[i].id) ?? '');
    const products = catalog.value.products.filter((p) => (query ? matches(searchIndex.value.get(p.id)!, query) : category === null || p.category === category));
    const total = lines.reduce((n, l) => n + unitPrice(l.product, l.options) * l.quantity, 0);
    const count = lines.reduce((n, l) => n + l.quantity, 0);
    const phoneWrong = phone.trim() !== '' && !isMobile(phone);

    useEffect(() => {
        const focus = (event: KeyboardEvent) => {
            if (event.key !== '/' || (event.target as Element).closest('input, textarea, select')) return;
            event.preventDefault();
            search.current?.focus();
        };
        document.addEventListener('keydown', focus);

        return () => document.removeEventListener('keydown', focus);
    }, []);

    // Di ponsel, tombol "Lihat nota" tidak perlu menutupi nota yang sudah terlihat.
    useEffect(() => {
        const watch = new IntersectionObserver(([entry]) => setNoteSeen(entry.isIntersecting), { rootMargin: '0px 0px -35%' });
        watch.observe(note.current!);

        return () => watch.disconnect();
    }, []);

    const add = (product: Product) => {
        const options = resolveOptions(catalog.value, product, []);
        const same = lines.find((l) => l.product.id === product.id && !l.note && text(l.options) === text(options));
        setLines(same ? lines.map((l) => (l === same ? { ...l, quantity: l.quantity + 1 } : l)) : [...lines, { key: next++, product, options, quantity: 1, note: '' }]);
        setCash(null);
    };
    const change = (key: number, values: Partial<Baris>) => {
        setLines(lines.map((l) => (l.key === key ? { ...l, ...values } : l)).filter((l) => l.quantity > 0));
        setCash(null);
    };
    const choose = (line: Baris, id: number, multiple: boolean, group: number[]) => {
        const ids = line.options.map((o) => o.id);
        const chosen = multiple ? (ids.includes(id) ? ids.filter((x) => x !== id) : [...ids, id]) : [...ids.filter((x) => !group.includes(x)), id];
        change(line.key, { options: resolveOptions(catalog.value, line.product, chosen) });
    };

    const pay = async () => {
        setBusy(true);
        try {
            const done = await kirim<Hasil>(url, {
                items: lines.map((l) => ({ product: l.product.id, quantity: l.quantity, options: l.options.map((o) => o.id), note: l.note || null })),
                method, table: method === 'meja' ? table : null, name, phone: phone || null, total,
            });
            kabari(`${done.label} masuk ke papan${done.member ? `, lampu di kartu ${done.member} bertambah saat selesai` : ''}.`, { label: 'Cetak struk', href: done.print });
            setLines([]);
            setOpen(null);
            setName('');
            setPhone('');
            setTable('');
            setCash(null);
            scrollTo({ top: 0, behavior: 'smooth' });
        } catch (error) {
            kabari((error as Error).message);
        }
        setBusy(false);
    };

    return (
        <div className="kasir">
            <div className="kasir-menu">
                <label className="cari"><span className="tersembunyi">Cari menu</span><Icon name="cari" /><input ref={search} type="search" value={query} placeholder="Cari menu" onChange={(e) => setQuery(e.currentTarget.value)}
                    onKeyDown={(e) => { if (e.key === 'Enter' && products[0] && query) { add(products[0]); setQuery(''); } }} /></label>
                <div className="kasir-kategori">
                    {[{ id: null as number | null, name: 'Semua' }, ...catalog.value.categories].map((c) => <button key={c.id ?? 0} type="button" aria-pressed={!query && category === c.id} onClick={() => { setCategory(c.id); setQuery(''); }}>{c.name}</button>)}
                </div>
                <div className="kasir-barang">
                    {products.map((p) => {
                        const out = store.stops.includes(p.id);
                        const chosen = lines.filter((l) => l.product.id === p.id).reduce((n, l) => n + l.quantity, 0);

                        return (
                            <button key={p.id} type="button" disabled={out} onClick={() => add(p)}>
                                <span className="mini"><ProductArt product={p} sizes="60px" /></span>
                                <span><strong>{p.name}</strong><small>{out ? 'Sedang habis' : rupiah(p.price)}</small></span>
                                {chosen > 0 && <b className="lencana-angka">{chosen}</b>}
                            </button>
                        );
                    })}
                </div>
                {!products.length && <p className="kosong-panel">Tidak ada menu yang cocok dengan "{query}".</p>}
            </div>

            <div className="bidang kasir-nota" ref={note}>
                <h2>Nota</h2>
                {!lines.length && <p className="kosong-panel">Ketuk menu untuk menambahkannya ke nota.</p>}
                {lines.length > 0 && (
                    <>
                        <ul className="kasir-isi">
                            {lines.map((l) => {
                                const hot = l.options.some((o) => o.effect === 'panas');
                                const groups = groupsOf(l.product).filter((g) => !(hot && g.slug === 'es'));

                                return (
                                    <li key={l.key}>
                                        <div className="atas"><span><strong>{l.product.name}</strong><small>{[text(l.options), l.note].filter(Boolean).join('. ') || 'Racikan biasa'}</small></span><b>{rupiah(unitPrice(l.product, l.options) * l.quantity)}</b></div>
                                        <div className="atas">
                                            <button type="button" className="tombol tombol-tipis tombol-kecil" aria-expanded={open === l.key} onClick={() => setOpen(open === l.key ? null : l.key)}>{open === l.key ? 'Selesai' : 'Racik'}</button>
                                            <Stepper small min={0} value={l.quantity} onChange={(quantity) => change(l.key, { quantity })} label={`Jumlah ${l.product.name}`} />
                                        </div>
                                        {open === l.key && (
                                            <div className="kasir-racik">
                                                {groups.map((g) => (
                                                    <div key={g.id} role="group" aria-label={g.name}><span>{g.name}</span>
                                                        {g.options.map((o) => <button key={o.id} type="button" aria-pressed={l.options.some((x) => x.id === o.id)} onClick={() => choose(l, o.id, g.multiple, g.options.map((x) => x.id))}>{o.name}{o.price > 0 && ` +${o.price / 1000}rb`}</button>)}
                                                    </div>
                                                ))}
                                                <input type="text" maxLength={120} placeholder="Catatan untuk barista" aria-label="Catatan untuk barista" value={l.note} onChange={(e) => change(l.key, { note: e.currentTarget.value })} />
                                            </div>
                                        )}
                                    </li>
                                );
                            })}
                        </ul>
                        <Choices name="cara" legend="Cara menerima" value={method} onChange={setMethod} options={[{ value: 'ambil', label: 'Bawa pulang' }, { value: 'meja', label: 'Minum di sini' }]} />
                        {method === 'meja' && tables.length > 0 && (
                            <label className="isian"><span>Meja</span><select value={table} onChange={(e) => setTable(e.currentTarget.value)}><option value="">Belum dipilih</option>{tables.map((t) => <option key={t}>{t}</option>)}</select></label>
                        )}
                        <Field label="Nama yang dipanggil" value={name} onChange={setName} max={40} placeholder="Tamu" />
                        <Field label="WhatsApp, untuk kartu setia" type="tel" value={phone} onChange={setPhone} max={20} placeholder="Boleh dikosongkan" error={phoneWrong ? 'Contohnya 0812 3456 7890' : null} />
                        <p className="kasir-total"><span>Total</span><span>{rupiah(total)}</span></p>
                        <div className="kata-cepat" role="group" aria-label="Uang yang diterima">
                            <button type="button" aria-pressed={cash === total} onClick={() => setCash(total)}>Uang pas</button>
                            {UANG.filter((u) => u > total).slice(0, 2).map((u) => <button key={u} type="button" aria-pressed={cash === u} onClick={() => setCash(u)}>{rupiah(u)}</button>)}
                        </div>
                        {cash !== null && cash > total && <p className="kasir-total"><span>Kembalian</span><span>{rupiah(cash - total)}</span></p>}
                        <WorkButton busy={busy} className="tombol-utama tombol-besar" disabled={phoneWrong} onClick={pay}>Sudah dibayar, mulai racik</WorkButton>
                    </>
                )}
            </div>
            {count > 0 && !noteSeen && <button type="button" className="tombol tombol-gelap tombol-besar kasir-lanjut" onClick={() => note.current?.scrollIntoView({ behavior: 'smooth' })}><span>Lihat nota ({count})</span><b>{rupiah(total)}</b></button>}
        </div>
    );
}

const node = document.getElementById('kasir');
if (node) {
    catalog.value = embedded()!;
    node.replaceChildren();
    createRoot(node).render(<Kasir url={node.dataset.url!} slug={node.dataset.gerai!} tables={JSON.parse(node.dataset.meja!)} />);
}
