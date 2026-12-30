import { useSignals } from '@preact/signals-react/runtime';
import { type RefObject, useRef } from 'react';
import { Icon } from '../art/Icon';
import { rupiah } from '../lib/format';
import { resolveOptions } from '../lib/pricing';
import { chime } from '../lib/sound';
import { href } from '../router';
import { add, known } from '../state/cart';
import { catalog } from '../state/catalog';
import { store } from '../state/session';
import { editing, toast } from '../state/ui';
import type { Product } from '../types';
import { ProductArt } from './Art';
import { flyToCart } from './Racik';

export const isSoldOut = (product: Product) => store.value.stops.includes(product.id);

/** Tombol tambah: langsung masuk keranjang dengan racikan biasa, dan masih bisa diubah lewat kabar yang muncul. */
function QuickAdd({ product, art }: { product: Product; art: RefObject<HTMLElement | null> }) {
    useSignals();
    const inCart = known.value.filter((l) => l.product === product.id).reduce((n, l) => n + l.quantity, 0);

    return (
        <button type="button" className={`tambah-cepat ${inCart ? 'ada' : ''}`} aria-label={`Tambah ${product.name}${inCart ? `, sudah ada ${inCart}` : ''}`} onClick={(event) => {
            event.preventDefault();
            event.stopPropagation();
            const id = add(product, resolveOptions(catalog.value, product, []).map((o) => o.id));
            flyToCart(art.current);
            chime('ketuk');
            toast(`${product.name} masuk keranjang.`, { tone: 'baik', action: product.groups.length ? { label: 'Ubah racikan', run: () => (editing.value = id) } : undefined });
        }}>
            {inCart ? <b key={inCart}>{inCart}</b> : <Icon name="tambah" size={22} />}
        </button>
    );
}

type Props = { product: Product; effects?: string[]; sizes?: string; describe?: boolean; eager?: boolean };

/** Satu menu: gambar, nama, harga, dan tombol tambah di sudut gambarnya. */
function Item({ product, effects, sizes, describe, eager, className }: Props & { className: string }) {
    useSignals();
    const art = useRef<HTMLSpanElement>(null);
    const soldOut = isSoldOut(product);

    return (
        <article className={`${className} ${soldOut ? 'habis' : ''}`}>
            <a href={href(`/menu/${product.slug}`)}>
                <span className="bingkai" ref={art}><ProductArt product={product} effects={effects} sizes={sizes} eager={eager} /></span>
                <strong>{product.name}</strong>
                {describe && product.description && <span className="menu-uraian">{product.description}</span>}
                <b>{rupiah(product.price)}{product.priceSource === 'perkiraan' && <small> perkiraan</small>}</b>
            </a>
            {soldOut ? <span className="lencana">Habis</span> : <QuickAdd product={product} art={art} />}
        </article>
    );
}

export const ProductRow = (props: Props) => <Item {...props} describe className="baris-menu" />;
export const ProductTile = (props: Props) => <Item sizes="(min-width: 1000px) 230px, 42vw" {...props} className="petak-menu" />;
