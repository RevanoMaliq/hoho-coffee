import { useSignals } from '@preact/signals-react/runtime';
import { useState } from 'react';
import { Icon } from '../art/Icon';
import { rupiah } from '../lib/format';
import { voucherAmount, voucherProblem } from '../lib/pricing';
import { groupToken, payable, scheduledAt, total, voucherCode } from '../state/cart';
import { catalog, now } from '../state/catalog';
import { member } from '../state/member';
import { session, store } from '../state/session';
import { toast } from '../state/ui';
import type { Voucher } from '../types';
import { Empty } from '../ui/controls';
import { Sheet } from '../ui/Sheet';

const worth = (v: Voucher) => (v.kind === 'persen' ? `${v.amount}%` : rupiah(v.amount).replace('.000', ' rb'));

function status(v: Voucher) {
    const q = total.value;
    const input = { store: store.value, method: session.value.method, items: payable.value, hasOrdered: member.value.hasOrdered, usedVouchers: member.value.usedVouchers, at: scheduledAt.value ?? now.value, isGroup: groupToken.value !== null };
    const problem = voucherProblem(v, input, q.subtotal, q.drinks);

    return { problem, amount: problem ? 0 : voucherAmount(v, q.subtotal - q.rewardDiscount, q.deliveryFee) };
}

/** Tiket voucher. Di beranda sekali tekan menyimpannya untuk keranjang. */
export function VoucherTicket({ voucher: v, inCart, onPick }: { voucher: Voucher; inCart?: boolean; onPick?: () => void }) {
    useSignals();
    const active = voucherCode.value === v.code;
    const { problem, amount } = inCart ? status(v) : { problem: null, amount: 0 };

    return (
        <article className={`tiket ${active ? 'aktif' : ''} ${problem ? 'redup' : ''}`}>
            <span className="tiket-nilai">{worth(v)}</span>
            <span className="tiket-isi"><strong>{v.name}</strong>{inCart && amount > 0 ? <span className="hemat">Hemat {rupiah(amount)}</span> : <span>{problem ?? v.description}</span>}</span>
            <button type="button" className="tombol tombol-kecil" aria-pressed={active} disabled={!!problem && !active} onClick={() => {
                voucherCode.value = active ? null : v.code;
                if (!inCart && !active) toast(`${v.code} dipakai otomatis di keranjang.`, { tone: 'baik' });
                if (inCart && !active) onPick?.();
            }}>{active ? (inCart ? 'Lepas' : 'Dipakai') : 'Pakai'}</button>
        </article>
    );
}

export function VoucherSheet({ open, onClose }: { open: boolean; onClose: () => void }) {
    useSignals();
    const [code, setCode] = useState('');
    const [error, setError] = useState<string | null>(null);
    const sorted = [...catalog.value.vouchers].sort((a, b) => status(b).amount - status(a).amount);

    return (
        <Sheet open={open} onClose={onClose} title="Voucher">
            <form className="kode-voucher" onSubmit={(e) => {
                e.preventDefault();
                const found = catalog.value.vouchers.find((v) => v.code === code.trim().toUpperCase());
                const problem = found ? status(found).problem : 'Kode voucher ini tidak dikenal.';
                setError(problem);
                if (found && !problem) {
                    voucherCode.value = found.code;
                    onClose();
                }
            }}>
                <label className="tersembunyi" htmlFor="kode-voucher">Kode voucher</label>
                <input id="kode-voucher" type="text" placeholder="Punya kode?" value={code} maxLength={20} autoComplete="off" onChange={(e) => setCode(e.currentTarget.value.toUpperCase())} />
                <button className="tombol tombol-tipis" disabled={!code.trim()}>Pakai</button>
            </form>
            {error && <p className="isian-galat" role="alert">{error}</p>}
            <div className="tumpuk">{sorted.map((v) => <VoucherTicket key={v.code} voucher={v} inCart onPick={onClose} />)}</div>
            {!sorted.length && <Empty title="Belum ada voucher"><Icon name="tiket" /></Empty>}
            {catalog.value.prototype && <p className="keterangan">Voucher di prototipe ini contoh, bukan promo HOHO Coffee.</p>}
        </Sheet>
    );
}
