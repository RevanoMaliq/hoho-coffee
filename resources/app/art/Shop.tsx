import { useEffect, useState } from 'react';
import { PHASES, type Phase } from '../lib/day';
import { Picture, type Shape } from './Picture';

type Layer = { phase: Phase; opacity: number };
type Props = { layers: Layer[]; shape?: Shape; sizes?: string; title?: string; eager?: boolean; all?: boolean; className?: string };

/** Gerai Tunjungan dari seberang jalan. Suasananya berupa lapisan gambar yang saling dileburkan. */
export function ShopView({ layers, shape, sizes, title, eager, all, className }: Props) {
    // Suasana lain baru dimuat saat dibutuhkan, lalu tetap tinggal supaya peralihannya mulus.
    const wanted = layers.map((l) => l.phase).join();
    const [loaded, setLoaded] = useState<Phase[]>(() => layers.map((l) => l.phase));
    useEffect(() => {
        setLoaded((now) => {
            const next = PHASES.filter((p) => now.includes(p) || all || wanted.split(',').includes(p));

            return next.length === now.length ? now : next;
        });
    }, [wanted, all]);

    return (
        <span className={`gerai-gambar ${className ?? ''}`} role={title ? 'img' : undefined} aria-label={title} aria-hidden={title ? undefined : true}>
            {loaded.map((phase) => <Picture key={phase} name={`gerai-${phase}`} shape={shape} sizes={sizes} eager={eager} style={{ opacity: layers.find((l) => l.phase === phase)?.opacity ?? 0 }} />)}
        </span>
    );
}
