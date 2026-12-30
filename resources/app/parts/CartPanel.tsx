import { useSignals } from '@preact/signals-react/runtime';
import { Icon } from '../art/Icon';
import { EMPTY_GLASS, imageProps } from '../art/images';
import { rupiah } from '../lib/format';
import { resolveOptions, unitPrice } from '../lib/pricing';
import { href } from '../router';
import { cartPath, change, count, groupToken, known, mine, remove, restore, type CartLine } from '../state/cart';
import { catalog, chosenText, productById } from '../state/catalog';
import { store } from '../state/session';
import { editing, toast } from '../state/ui';
import { Stepper } from '../ui/controls';
import { ProductArt } from './Art';

/** Gelas kosong, untuk keranjang yang belum terisi. */
export const EmptyCup = () => <span className="bingkai"><span className="gambar minuman" aria-hidden="true"><img {...imageProps(EMPTY_GLASS, '170px')} alt="" /></span></span>;

/** Satu baris keranjang. Menekan namanya membuka lagi lembar racik. */
export function CartRow({ line }: { line: CartLine }) {
    useSignals();
    const product = productById.value.get(line.product)!;
    const options = resolveOptions(catalog.value, product, line.options);
    const text = chosenText(product, options);
    const soldOut = store.value.stops.includes(product.id);

    return (
        <li className={`baris-keranjang ${soldOut ? 'habis' : ''}`}>
            <span className="bingkai"><ProductArt product={product} effects={options.flatMap((o) => o.effect ?? [])} sizes="80px" /></span>
            <div>
                <button type="button" className="baris-nama" onClick={() => (editing.value = line.id)}><strong>{product.name}</strong><Icon name="ubah" size={16} /></button>
                {text && <span>{text}</span>}
                {line.note && <span className="kutipan">{line.note}</span>}
                {soldOut && <em>Habis di {store.value.name}</em>}
                <span className="baris-bawah">
                    <b>{rupiah(unitPrice(product, options) * line.quantity)}</b>
                    <Stepper small min={0} value={line.quantity} label={`Jumlah ${product.name}`} onChange={(quantity) => {
                        if (quantity > 0) return change(line.id, { quantity });
                        remove(line.id);
                        toast(`${product.name} dihapus.`, { action: { label: 'Kembalikan', run: () => restore(line) } });
                    }} />
                </span>
            </div>
        </li>
    );
}

/** Keranjang di sisi kanan menu, hanya di layar lebar. */
export function CartPanel() {
    useSignals();
    return (
        <aside className="panel-keranjang" aria-label="Keranjang">
            <h2>{groupToken.value ? 'Bagianmu' : 'Keranjang'}</h2>
            {count.value ? (
                <>
                    <ul>{known.value.map((line) => <CartRow key={line.id} line={line} />)}</ul>
                    <a className="tombol tombol-utama" href={href(cartPath())}><span>{groupToken.value ? 'Lihat pesan bareng' : 'Lanjut'}</span><b>{rupiah(mine.value.subtotal)}</b></a>
                </>
            ) : (
                <div className="panel-kosong">
                    <EmptyCup />
                    <p>Gelasnya masih kosong. Tekan tanda tambah di menu.</p>
                </div>
            )}
        </aside>
    );
}
