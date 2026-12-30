import { useSignals } from '@preact/signals-react/runtime';
import { useEffect, useRef, useState } from 'react';
import { read, write } from '../lib/storage';
import { catalog } from '../state/catalog';
import { ProductArt } from './Art';

const shuffle = <T,>(list: T[]): T[] => list.map((v) => [Math.random(), v] as const).sort((a, b) => a[0] - b[0]).map((x) => x[1]);

/** Cari pasangan gelas sambil menunggu. HOHO dikenal dengan komik dan permainannya. */
export function MemoryGame() {
    useSignals();
    const deal = () => {
        const picks = shuffle(catalog.value.products.filter((p) => p.kind === 'minuman')).slice(0, 6);

        return shuffle([...picks, ...picks]);
    };
    const [cards, setCards] = useState(deal);
    const [open, setOpen] = useState<number[]>([]);
    const [found, setFound] = useState<number[]>([]);
    const [moves, setMoves] = useState(0);
    const [best, setBest] = useState(() => read<number | null>('pasangan', null));
    const timer = useRef(0);
    const done = found.length === cards.length;

    useEffect(() => () => clearTimeout(timer.current), []);
    useEffect(() => {
        if (done && (best === null || moves < best)) {
            setBest(moves);
            write('pasangan', moves);
        }
    }, [done]);

    const flip = (i: number) => {
        if (open.includes(i) || found.includes(i) || open.length === 2) return;
        const next = [...open, i];
        setOpen(next);
        if (next.length < 2) return;
        setMoves(moves + 1);
        const [a, b] = next;
        const pair = cards[a].id === cards[b].id;
        timer.current = window.setTimeout(() => {
            if (pair) setFound((f) => [...f, a, b]);
            setOpen([]);
        }, pair ? 320 : 850);
    };
    const restart = () => {
        setCards(deal());
        setOpen([]);
        setFound([]);
        setMoves(0);
    };

    return (
        <section className="blok permainan" aria-labelledby="permainan">
            <h2 id="permainan">Main sebentar</h2>
            <p>{done ? `Selesai dalam ${moves} langkah.${best === moves ? ' Itu rekormu.' : ''}` : 'Cari pasangan gelas yang sama.'}{!done && best !== null && ` Rekormu ${best} langkah.`}</p>
            <div className="kisi-permainan">
                {cards.map((p, i) => {
                    const up = open.includes(i) || found.includes(i);

                    return (
                        <button key={i} type="button" className={`${up ? 'terbuka' : ''} ${found.includes(i) ? 'cocok' : ''}`} onClick={() => flip(i)} aria-label={up ? p.name : `Kartu ${i + 1}, tertutup`}>
                            <span className="kartu-depan" /><span className="kartu-belakang">{up && <ProductArt product={p} sizes="90px" />}</span>
                        </button>
                    );
                })}
            </div>
            {done && <button type="button" className="tombol tombol-tipis" onClick={restart}>Main lagi</button>}
        </section>
    );
}
