import { useSignals } from '@preact/signals-react/runtime';
import { type CSSProperties, useMemo, useState } from 'react';
import { rupiah } from '../lib/format';
import { tasteGap } from '../lib/taste';
import { href } from '../router';
import { catalog } from '../state/catalog';
import { store } from '../state/session';
import { ProductArt } from './Art';

const QUESTIONS = [
    { key: 'kopi', left: 'Tanpa kopi', right: 'Kopi kuat', name: 'Kopi' },
    { key: 'manis', left: 'Tawar', right: 'Manis', name: 'Manis' },
    { key: 'creamy', left: 'Segar', right: 'Creamy', name: 'Segar atau creamy' },
] as const;

/** Tiga geseran, satu rekomendasi yang langsung berubah. Untuk yang bingung memilih dari puluhan nama. */
export function TasteFinder() {
    useSignals();
    const [wish, setWish] = useState({ kopi: 60, manis: 55, creamy: 65 });
    const picks = useMemo(() => {
        const target = { kopi: (wish.kopi / 100) * 5, manis: (wish.manis / 100) * 5, susu: (wish.creamy / 100) * 5, segar: (1 - wish.creamy / 100) * 5 };
        // "Tanpa kopi" berarti benar-benar tanpa kopi, bukan kopinya sedikit.
        const allowed = catalog.value.products.filter((p) => p.taste && !store.value.stops.includes(p.id) && (wish.kopi > 12 || p.taste.kopi === 0));

        return allowed.map((product) => ({ product, gap: tasteGap(product, target) })).sort((a, b) => a.gap - b.gap).slice(0, 3).map((x) => x.product);
    }, [wish, catalog.value, store.value]);
    const [best, ...others] = picks;
    if (!best) return null;

    return (
        <section className="cari-rasa" aria-labelledby="cari-rasa">
            <div className="cari-rasa-teks">
                <h2 id="cari-rasa">Bingung pilih?</h2>
                <p>Geser sesuai seleramu, gelasnya ikut berganti.</p>
                {QUESTIONS.map((q) => (
                    <label key={q.key} className="geser" style={{ '--nilai': `${wish[q.key]}%` } as CSSProperties}>
                        <span className="tersembunyi">{q.name}</span>
                        <input type="range" min="0" max="100" step="5" value={wish[q.key]} onChange={(e) => setWish({ ...wish, [q.key]: Number(e.currentTarget.value) })} aria-valuetext={wish[q.key] < 35 ? q.left : wish[q.key] > 65 ? q.right : 'Di tengah'} />
                        <span className="geser-ujung" aria-hidden="true"><span>{q.left}</span><span>{q.right}</span></span>
                    </label>
                ))}
            </div>
            <div className="cari-rasa-hasil" aria-live="polite">
                <a className="hasil-utama" href={href(`/menu/${best.slug}`)}>
                    <ProductArt product={best} effects={wish.manis < 25 ? ['gula-kurang'] : []} sizes="(min-width: 1000px) 300px, 45vw" />
                    <span key={best.id}><small>Paling cocok</small><strong>{best.name}</strong><b>{rupiah(best.price)}</b></span>
                </a>
                <p>Atau {others.map((p, i) => <span key={p.id}>{i > 0 && ' dan '}<a href={href(`/menu/${p.slug}`)}>{p.name}</a></span>)}</p>
            </div>
        </section>
    );
}
