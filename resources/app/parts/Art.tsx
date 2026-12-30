import { useSignals } from '@preact/signals-react/runtime';
import { useEffect, useRef, useState, type CSSProperties } from 'react';
import { EMPTY_GLASS, EXTRAS, hasImage, imageFor, imageProps, type Kind } from '../art/images';
import { productById } from '../state/catalog';
import type { OrderItem, Product } from '../types';

type Props = {
    art: string | null;
    kind: Kind;
    photo?: string | null;
    effects?: string[];
    /** 0 sampai 1: seberapa penuh gelasnya. Dipakai di halaman status pesanan. */
    level?: number;
    /** Nama di label gelas. */
    name?: string;
    /** Tambahan seperti espresso dan cookies berdiri di samping gelas. */
    extras?: boolean;
    sizes?: string;
    eager?: boolean;
    className?: string;
    title?: string;
};

/** Gambar yang melebur ke gambar berikutnya. Yang lama baru dilepas setelah yang baru siap digambar. */
function Fading({ name, sizes, eager, style }: { name: string; sizes: string; eager?: boolean; style?: CSSProperties }) {
    const [layers, setLayers] = useState([name]);
    const latest = useRef(name);
    latest.current = name;
    useEffect(() => {
        if (layers[layers.length - 1] === name) return;
        const image = new Image();
        Object.assign(image, imageProps(name, sizes));
        const show = () => latest.current === name && setLayers((now) => (now[now.length - 1] === name ? now : [now[now.length - 1], name]));
        image.decode().then(show, show);
    }, [name]);

    return layers.map((layer, i) => (
        <img key={layer} {...imageProps(layer, sizes)} alt="" decoding="async" loading={eager ? undefined : 'lazy'} className={layers.length > 1 && i === layers.length - 1 ? 'datang' : undefined} style={style}
            onAnimationEnd={() => setLayers([layer])} />
    ));
}

/** Foto bila menunya sudah punya. Selain itu gambar tiga dimensi yang mengikuti pilihan pembeli. */
export function Art({ art, kind, photo, effects = [], level, name, extras, sizes = '(min-width: 1000px) 240px, 45vw', eager, className = '', title }: Props) {
    const label = { role: title ? 'img' : undefined, 'aria-label': title, 'aria-hidden': title ? undefined : true };
    if (photo) return <span className={`gambar foto ${className}`} {...label}><img src={photo} alt="" loading="lazy" decoding="async" /></span>;

    const image = imageFor(art, kind, effects);
    const glass = kind === 'minuman' && !image.endsWith('-panas');
    const beside = extras ? [...new Set(effects)].filter((e) => EXTRAS[e] && hasImage(EXTRAS[e])) : [];
    // Cairan di gambar mulai dari 20% dan berakhir di 84% tinggi gambar.
    const mask = level === undefined ? undefined : ({ '--isi': `${20 + 66 * Math.min(1, Math.max(0, level))}%` } as CSSProperties);

    return (
        <span className={`gambar ${kind} ${effects.includes('besar') ? 'besar' : ''} ${mask ? 'terisi' : ''} ${className}`} style={mask} {...label}>
            {mask && <img {...imageProps(glass && hasImage(EMPTY_GLASS) ? EMPTY_GLASS : image, sizes)} alt="" className={glass ? 'wadah' : 'wadah bayang'} />}
            <span className="wujud"><Fading name={image} sizes={sizes} eager={eager} /></span>
            {beside.map((effect, i) => (
                <span key={effect} className={`samping samping-${i + 1}`}>
                    <img {...imageProps(EXTRAS[effect], '120px')} alt="" />
                    {effects.filter((e) => e === effect).length > 1 && <b>{effects.filter((e) => e === effect).length}x</b>}
                </span>
            ))}
            {name && kind === 'minuman' && <span className="label-nama">{name}</span>}
        </span>
    );
}

export const ProductArt = ({ product, ...rest }: { product: Product } & Omit<Props, 'art' | 'kind' | 'photo'>) => <Art art={product.art} kind={product.kind} photo={product.photo} {...rest} />;

export function ItemArt({ item, ...rest }: { item: Pick<OrderItem, 'art' | 'kind' | 'options' | 'product'> } & Omit<Props, 'art' | 'kind' | 'photo' | 'effects'>) {
    useSignals();
    const photo = item.product === null ? null : productById.value.get(item.product)?.photo;

    return <Art art={item.art} kind={item.kind} photo={photo} effects={item.options.flatMap((o) => o.effect ?? [])} {...rest} />;
}
