import { useMemo } from 'react';
import { encode } from 'uqr';

/** Kode QR sebagai satu jalur SVG, tajam di ukuran berapa pun. */
export function Qr({ value, title, className: cls, color = '#232b1d' }: { value: string; title: string; className?: string; color?: string }) {
    const { d, size } = useMemo(() => {
        const { data, size: n } = encode(value, { border: 0 });
        let path = '';
        data.forEach((row, y) => row.forEach((on, x) => {
            if (on) path += `M${x} ${y}h1v1h-1z`;
        }));

        return { d: path, size: n };
    }, [value]);

    return <svg viewBox={`0 0 ${size} ${size}`} className={cls} role="img" aria-label={title} shapeRendering="crispEdges"><path d={d} fill={color} /></svg>;
}
