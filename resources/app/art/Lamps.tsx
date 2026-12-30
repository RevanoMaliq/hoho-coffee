import type { CSSProperties } from 'react';
import { imageProps } from './images';

/* Tinggi gantungan lampu dalam persen kotaknya. Baris tunggal di layar lebar, dua baris di ponsel. */
const WIDE = [54, 30, 64, 42, 72, 34, 60, 46];
const UPPER = [30, 20, 34, 24];
const LOWER = [74, 62, 78, 66];

function place(i: number, total: number): CSSProperties {
    const half = Math.ceil(total / 2);
    const lower = i >= half;
    const column = lower ? i - half : i;
    const step = 100 / (half + 0.14);

    return {
        '--x': `${((i + 0.5) / total) * 100}%`, '--y': `${WIDE[i % WIDE.length]}%`,
        // Baris bawah digeser setengah kolom supaya kabelnya lewat di antara lampu baris atas.
        '--xs': `${step * (column + 0.36 + (lower ? 0.46 : 0))}%`, '--ys': `${(lower ? LOWER : UPPER)[column % 4]}%`,
    } as CSSProperties;
}

type Props = { lit: number; total: number; just?: number[]; title?: string; className?: string };

/** Kartu setia: satu minuman menyalakan satu lampu bola, seperti yang tergantung di gerai Tunjungan. */
export const Lamps = ({ lit, total, just = [], title, className }: Props) => (
    <div className={`lampu-lampu ${className ?? ''}`} role={title ? 'img' : undefined} aria-label={title} aria-hidden={title ? undefined : true}>
        <img {...imageProps('lampu-dinding', '(min-width: 1000px) 1200px, 100vw')} alt="" className="lampu-dinding" loading="lazy" decoding="async" />
        {Array.from({ length: total }, (_, i) => (
            <span key={i} className={`lampu ${i < lit ? 'menyala' : ''} ${just.includes(i) ? 'baru' : ''}`} style={place(i, total)}>
                <img {...imageProps('lampu-mati', '120px')} alt="" className="lampu-mati" loading="lazy" decoding="async" />
                <img {...imageProps('lampu-nyala', '600px')} alt="" className="lampu-cahaya" loading="lazy" decoding="async" />
            </span>
        ))}
    </div>
);
