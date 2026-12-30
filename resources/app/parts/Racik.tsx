import { useSignals } from '@preact/signals-react/runtime';
import { useEffect, useMemo, useRef, useState } from 'react';
import { Icon } from '../art/Icon';
import { rupiah } from '../lib/format';
import { PREVIEW } from '../lib/mode';
import { resolveOptions, unitPrice } from '../lib/pricing';
import { share } from '../lib/share';
import { chime } from '../lib/sound';
import { tasteWith } from '../lib/taste';
import { absolute } from '../router';
import { add, change, groupToken, type CartLine } from '../state/cart';
import { catalog, groupsOf } from '../state/catalog';
import { session, store } from '../state/session';
import { toast } from '../state/ui';
import type { OptionGroup, Product } from '../types';
import { Choices, Notice, Stepper } from '../ui/controls';
import { Sheet } from '../ui/Sheet';
import { ProductArt } from './Art';
import { priceNote } from './price';
import { TasteMeter } from './TasteMeter';

const PHRASES = { minuman: ['Tanpa sedotan', 'Esnya dipisah', 'Kopinya jangan terlalu pahit'], makanan: ['Sausnya dipisah', 'Tidak pedas', 'Minta alat makan'] };

function toggleMany(current: number[], id: number, times: number): number[] {
    return [...current.filter((x) => x !== id), ...Array<number>(times).fill(id)];
}

/** Menerbangkan gambar gelas ke keranjang. Tujuannya dicari setelah bilah keranjangnya selesai digambar. */
export function flyToCart(from: Element | null | undefined) {
    const art = from?.querySelector('img');
    if (!art || matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    const a = art.getBoundingClientRect();
    const copy = art.cloneNode(true) as HTMLElement;
    Object.assign(copy.style, { position: 'fixed', left: `${a.left}px`, top: `${a.top}px`, width: `${a.width}px`, height: `${a.height}px`, zIndex: '90', pointerEvents: 'none', margin: '0' });
    document.body.append(copy);
    requestAnimationFrame(() => {
        const target = [...document.querySelectorAll('[data-keranjang]')].find((n) => n.getClientRects().length > 0);
        const b = target?.getBoundingClientRect() ?? new DOMRect(innerWidth / 2 - 34, innerHeight - 60, 40, 40);
        const dx = b.left + 34 - (a.left + a.width / 2);
        const dy = b.top + b.height / 2 - (a.top + a.height / 2);
        copy.animate([
            { transform: 'none', opacity: 1 },
            { transform: `translate(${dx * 0.45}px, ${dy * 0.35 - 60}px) scale(.7) rotate(-8deg)`, opacity: 1, offset: 0.45 },
            { transform: `translate(${dx}px, ${dy}px) scale(.12) rotate(6deg)`, opacity: 0.4 },
        ], { duration: 620, easing: 'cubic-bezier(.5,.1,.3,1)' }).finished.finally(() => copy.remove());
    });
}

function GroupField({ group, value, onChange }: { group: OptionGroup; value: number[]; onChange: (value: number[]) => void }) {
    if (group.multiple) {
        return (
            <section className="racik-grup">
                <h3>{group.name}{group.hint && <small>{group.hint}</small>}</h3>
                <ul className="tambahan">
                    {group.options.map((o) => {
                        const times = value.filter((x) => x === o.id).length;

                        return (
                            <li key={o.id} className={times ? 'aktif' : ''}>
                                <span><strong>{o.name}</strong>{o.price > 0 && `+${rupiah(o.price)}`}</span>
                                {times ? <Stepper small min={0} max={3} value={times} label={o.name} onChange={(n) => onChange(toggleMany(value, o.id, n))} />
                                    : <button type="button" className="bulat" aria-label={`Tambah ${o.name}`} onClick={() => onChange(toggleMany(value, o.id, 1))}><Icon name="tambah" size={20} /></button>}
                            </li>
                        );
                    })}
                </ul>
            </section>
        );
    }
    const ids = group.options.map((o) => o.id);
    const chosen = group.options.find((o) => value.includes(o.id)) ?? group.options.find((o) => o.default) ?? group.options[0];

    return (
        <section className="racik-grup">
            <h3>{group.name}</h3>
            <Choices name={group.slug} legend={group.name} value={chosen?.id ?? null} onChange={(id) => onChange([...value.filter((x) => !ids.includes(x)), id])}
                options={group.options.map((o) => ({ value: o.id, label: o.name, hint: o.price > 0 ? `+${rupiah(o.price)}` : undefined }))} />
        </section>
    );
}

type Props = { product: Product | null; line?: CartLine | null; preset?: number[]; onClose: () => void; history?: boolean };

/** Lembar meracik: gelasnya berubah mengikuti setiap pilihan. */
export function Racik({ product: current, line, preset, onClose, history }: Props) {
    useSignals();
    // Menu terakhir tetap digambar selama lembarnya menutup.
    const last = useRef<Product | null>(current);
    if (current) last.current = current;
    const product = last.current;
    const [options, setOptions] = useState<number[]>(line?.options ?? preset ?? []);
    const [quantity, setQuantity] = useState(1);
    const [note, setNote] = useState('');
    const art = useRef<HTMLDivElement>(null);

    useEffect(() => {
        if (!current) return;
        setOptions(line?.options ?? preset ?? []);
        setQuantity(line?.quantity ?? 1);
        setNote(line?.note ?? '');
    }, [current?.id, line?.id]);

    const chosen = useMemo(() => (product ? resolveOptions(catalog.value, product, options) : []), [product, options, catalog.value]);
    if (!product) return null;

    const effects = chosen.flatMap((o) => o.effect ?? []);
    const hot = effects.includes('panas');
    const unit = unitPrice(product, chosen);
    const soldOut = store.value.stops.includes(product.id);
    const name = session.value.name.trim().split(' ')[0];
    const why = priceNote(product);
    const submit = () => {
        const ids = chosen.map((o) => o.id);
        if (line) {
            change(line.id, { options: ids, quantity, note: note.trim() });
            toast('Racikannya sudah diubah.', { tone: 'baik' });
        } else {
            add(product, ids, quantity, note.trim());
            flyToCart(art.current);
            chime('ketuk');
            toast(`${product.name} masuk ${groupToken.value ? 'ke bagianmu' : 'keranjang'}.`, { tone: 'baik' });
        }
        onClose();
    };

    return (
        <Sheet open={current !== null} onClose={onClose} title={product.name} hideTitle history={history} className="racik" footer={
            <div className="racik-kaki">
                <Stepper value={quantity} onChange={setQuantity} label="Jumlah" />
                <button type="button" className="tombol tombol-utama" onClick={submit} disabled={soldOut}>
                    {soldOut ? `Habis di ${store.value.name}` : <><span>{line ? 'Simpan' : 'Tambah'}</span><b>{rupiah(unit * quantity)}</b></>}
                </button>
            </div>
        }>
            <div className="racik-gambar" ref={art}>
                <ProductArt product={product} effects={effects} extras name={product.kind === 'minuman' && name && name.length <= 11 ? name : undefined} title={product.name} sizes="(min-width: 720px) 380px, 60vw" />
            </div>
            <div className="racik-isi">
                <header>
                    <div className="racik-judul"><h2>{product.name}</h2>{!PREVIEW && <button type="button" className="bulat" onClick={() => share({ title: product.name, url: absolute(`/menu/${product.slug}`) }, 'Tautannya tersalin.')} aria-label="Bagikan menu ini"><Icon name="bagikan" size={20} /></button>}</div>
                    {product.description && <p>{product.description}</p>}
                    <p className="racik-harga"><strong>{rupiah(product.price)}</strong>{why && <small>{why}</small>}</p>
                </header>
                {product.taste && <section className="racik-rasa"><h3>Perkiraan rasa</h3><TasteMeter taste={tasteWith(product.taste, effects)} /></section>}
                {groupsOf(product).filter((g) => !(hot && g.slug === 'es')).map((g) => <GroupField key={g.id} group={g} value={options} onChange={setOptions} />)}
                <section className="racik-grup">
                    <h3><label htmlFor="catatan-racik">Catatan untuk barista</label></h3>
                    <input id="catatan-racik" type="text" maxLength={120} placeholder="Tulis kalau ada permintaan khusus" value={note} onChange={(e) => setNote(e.currentTarget.value)} />
                    <div className="kata-cepat">
                        {PHRASES[product.kind].map((phrase) => <button key={phrase} type="button" aria-pressed={note.includes(phrase)} onClick={() => setNote(note.includes(phrase) ? note.replace(phrase, '').replace(/^, |, $|, (?=, )/g, '').trim() : [note.trim(), phrase].filter(Boolean).join(', '))}>{phrase}</button>)}
                    </div>
                </section>
                {(product.contains.length > 0 || product.note) && (
                    <Notice>{product.contains.length > 0 && <>Mengandung {product.contains.join(', ')}. </>}{product.note}</Notice>
                )}
            </div>
        </Sheet>
    );
}
