import { useSignals } from '@preact/signals-react/runtime';
import { useEffect, useMemo, useRef, useState } from 'react';
import { api, ApiError } from '../api';
import { Icon } from '../art/Icon';
import { isMobile, rupiah } from '../lib/format';
import { distanceText, distanceTo, locate } from '../lib/geo';
import { slots } from '../lib/hours';
import { tasteGap } from '../lib/taste';
import { clock, dateText, wire } from '../lib/time';
import { CartRow, EmptyCup } from '../parts/CartPanel';
import { Footer, PageHead } from '../parts/chrome';
import { ProductTile } from '../parts/Product';
import { MethodSwitch, StoreButton } from '../parts/StorePicker';
import { VoucherSheet } from '../parts/Vouchers';
import { go, href } from '../router';
import { cartPath, clearCart, count, group, groupToken, known, leaveGroup, payable, scheduledAt, total, withReward, voucher, voucherCode } from '../state/cart';
import { catalog, chosenText, now, productById } from '../state/catalog';
import { loadMember, member } from '../state/member';
import { remember } from '../state/orders';
import { openNow, patch, session, store, storesByDistance } from '../state/session';
import { dismissAll, failed, toast, toasts } from '../state/ui';
import type { Payment } from '../types';
import { Choices, Empty, Field, Notice, TextArea, WorkButton } from '../ui/controls';
import { Sheet } from '../ui/Sheet';

const timesNow = () => slots(store.value, catalog.value.settings, now.value, session.value.method === 'antar' ? total.value.wait[1] : 0);
const ARRIVES = { ambil: 'Diambil', antar: 'Sampai', meja: 'Disajikan' };

function TimeSheet({ open, onClose }: { open: boolean; onClose: () => void }) {
    useSignals();
    const days = useMemo(() => (open ? timesNow() : []), [open]);
    const [day, setDay] = useState(0);
    const at = Math.min(day, Math.max(0, days.length - 1));

    return (
        <Sheet open={open} onClose={onClose} title="Pilih waktu">
            {openNow.value.takesOrders && (
                <button type="button" className={`waktu-sekarang ${scheduledAt.value === null ? 'terpilih' : ''}`} onClick={() => { scheduledAt.value = null; onClose(); }}>
                    <strong>Secepatnya</strong><span>Sekitar {total.value.wait[0]} sampai {total.value.wait[1]} menit</span>
                </button>
            )}
            {days.length ? (
                <>
                    {days.length > 1 && <Choices name="hari" legend="Hari" value={at} onChange={setDay} options={days.map((d, i) => ({ value: i, label: dateText(d.day, now.value) }))} />}
                    <div className="kisi-waktu">
                        {days[at].times.map((t) => <button key={t} type="button" aria-pressed={scheduledAt.value === t} onClick={() => { scheduledAt.value = t; onClose(); }}>{clock(t)}</button>)}
                    </div>
                </>
            ) : <Empty title="Belum ada waktu yang bisa dipilih"><p>Coba gerai lain.</p></Empty>}
        </Sheet>
    );
}

function Address({ error }: { error?: string }) {
    useSignals();
    const place = session.value.place;
    const [busy, setBusy] = useState(false);
    // Gerai terdekat yang melayani antar dipilihkan, supaya ongkirnya paling murah.
    const nearest = (next: typeof place) => {
        const best = [...storesByDistance.value].filter((s) => s.delivery && (groupToken.value === null || s.slug === store.value.slug))
            .sort((a, b) => (distanceTo(a, next, catalog.value.areas) ?? 99) - (distanceTo(b, next, catalog.value.areas) ?? 99))[0];
        const moved = best && best.slug !== store.value.slug;
        patch({ place: next, store: best?.slug ?? store.value.slug });
        if (moved) toast(`Diantar dari ${best.name}, gerai terdekat dari alamatmu.`);
    };

    return (
        <div className="alamat">
            <div className="alamat-daerah">
                <div className="isian">
                    <label htmlFor="daerah">Daerah tujuan</label>
                    <span className="pilih-daerah">
                        <select id="daerah" value={place.area ?? ''} onChange={(e) => nearest({ ...place, area: e.currentTarget.value || null, lat: null, lng: null })}>
                            <option value="">{place.lat !== null ? 'Memakai lokasi ponsel' : 'Pilih kecamatan'}</option>
                            {Object.keys(catalog.value.areas).map((a) => <option key={a}>{a}</option>)}
                        </select>
                        <Icon name="bawah" size={18} />
                    </span>
                </div>
                <WorkButton className="tombol-tipis" busy={busy} onClick={async () => {
                    setBusy(true);
                    try {
                        const [lat, lng] = await locate();
                        nearest({ ...place, area: null, lat, lng });
                    } catch (e) {
                        failed(e);
                    }
                    setBusy(false);
                }}><Icon name="bidik" size={20} />Lokasiku</WorkButton>
            </div>
            <Field label="Alamat lengkap" placeholder="Nama jalan, nomor, dan patokan" autoComplete="street-address" max={200} value={place.address} error={error} onChange={(address) => patch({ place: { ...session.value.place, address } })} />
        </div>
    );
}

function TablePick({ error }: { error?: string }) {
    useSignals();
    const table = session.value.table;
    const names = Array.from({ length: store.value.tables }, (_, i) => String(i + 1));

    return (
        <div>
            {table?.token ? <p className="meja-terpilih"><Icon name="qr" />Meja {table.name}, dari kode QR</p> : (
                <>
                    <h3>Nomor meja</h3>
                    <div className="kisi-waktu meja">{names.map((n) => <button key={n} type="button" aria-pressed={table?.name === n} onClick={() => patch({ table: { token: null, name: n, store: store.value.slug }, store: store.value.slug })}>{n}</button>)}</div>
                </>
            )}
            {error && <p className="isian-galat" role="alert">{error}</p>}
        </div>
    );
}

/** Yang rasanya melengkapi isi keranjang: camilan bila belum ada, selain itu minuman yang mirip. */
function Extras() {
    useSignals();
    const inCart = new Set(known.value.map((l) => l.product));
    const products = known.value.map((l) => productById.value.get(l.product)!);
    const hasFood = products.some((p) => p.kind === 'makanan');
    const options = catalog.value.products.filter((p) => !inCart.has(p.id) && !store.value.stops.includes(p.id) && p.kind === (hasFood ? 'minuman' : 'makanan'));
    const base = products.find((p) => p.taste)?.taste;
    const picks = (hasFood && base ? options.sort((a, b) => tasteGap(a, base) - tasteGap(b, base)) : options.sort((a, b) => Number(b.favorite) - Number(a.favorite))).slice(0, 6);
    if (!picks.length) return null;

    return <section className="blok"><h2>{hasFood ? 'Tambah minuman' : 'Tambah camilan'}</h2><div className="geser-samping rapat">{picks.map((p) => <ProductTile key={p.id} product={p} />)}</div></section>;
}

export function Cart() {
    useSignals();
    const [times, setTimes] = useState(false);
    const [vouchers, setVouchers] = useState(false);
    const [note, setNote] = useState('');
    const [errors, setErrors] = useState<Record<string, string>>({});
    const [busy, setBusy] = useState(false);
    const { method, name, phone, payment, table, place } = session.value;
    const q = total.value;
    const isGroup = groupToken.value !== null;
    const members = group.value?.members.filter((m) => m.items.length) ?? [];
    const canReward = member.value.rewards > 0 && q.drinks > 0;
    const mustSchedule = !openNow.value.takesOrders;

    useEffect(() => {
        loadMember();
        // Isi keranjangnya sudah terlihat, jadi kabar "masuk keranjang" tidak perlu menutupi formulirnya.
        toasts.value = toasts.value.filter((t) => t.tone !== 'baik');
        // Waktu yang sudah lewat dilepas lagi.
        if (scheduledAt.value !== null && scheduledAt.value < now.value + 20 * 60_000) scheduledAt.value = null;
    }, []);
    useEffect(() => {
        if (method === 'antar' && payment === 'kasir') patch({ payment: 'qris' });
    }, [method]);
    // Saat gerai tutup, waktu paling awal sudah terisi. Waktu yang dipilih pembeli sendiri tidak disentuh.
    const earliest = useRef<number | null>(null);
    useEffect(() => {
        if (scheduledAt.value !== null && scheduledAt.value !== earliest.current) return;
        scheduledAt.value = earliest.current = mustSchedule ? (timesNow()[0]?.times[0] ?? null) : null;
    }, [mustSchedule, store.value.slug, method]);

    // Hanya pembuat pesan bareng yang membayar. Yang lain, juga yang memuat ulang halaman ini, kembali ke halaman bersama.
    const astray = isGroup && !group.value?.members.some((m) => m.me && m.host);
    useEffect(() => {
        if (astray) go(cartPath(), { replace: true });
    }, []);
    if (astray) return <main className="halaman"><div className="muat" aria-label="Membuka pesan bareng" /></main>;

    if (!q.lines.length) {
        return (
            <main className="halaman">
                <Empty page title="Keranjangmu masih kosong" art={<EmptyCup />}>
                    <a className="tombol tombol-utama" href={href('/menu')}>Lihat menu</a>
                </Empty>
            </main>
        );
    }

    const submit = async () => {
        const next: Record<string, string> = {};
        if (name.trim().length < 2) next.name = 'Isi nama yang akan dipanggil barista.';
        if (method !== 'meja' && !phone.trim()) next.phone = 'Isi nomor WhatsApp supaya gerai bisa menghubungimu.';
        else if (phone.trim() && !isMobile(phone)) next.phone = 'Nomor WhatsApp belum benar. Contohnya 0812 3456 7890.';
        if (method === 'antar' && place.address.trim().length < 8) next.address = 'Isi alamat lengkap supaya kurir tidak tersesat.';
        if (method === 'meja' && (!table || table.store !== store.value.slug)) next.table = 'Pilih nomor mejamu dulu.';
        if (mustSchedule && scheduledAt.value === null) next.scheduledAt = `${store.value.name}: ${openNow.value.text.toLowerCase()}. Pilih waktu ambilnya.`;
        setErrors(next);
        const problem = Object.values(next)[0] ?? q.problems[0];
        if (problem) {
            toast(problem, { tone: 'salah' });
            requestAnimationFrame(() => (document.querySelector('.isian.salah input, .isian-galat') as HTMLElement | null)?.scrollIntoView({ block: 'center', behavior: 'smooth' }));

            return;
        }
        setBusy(true);
        try {
            const order = await api.place({
                store: store.value.slug, method, payment, items: payable.value, name: name.trim(), phone: phone.trim() || null, note: note.trim() || null,
                voucher: q.voucherProblem ? null : voucherCode.value, reward: withReward.value && canReward,
                area: place.area, lat: place.lat, lng: place.lng, address: method === 'antar' ? place.address.trim() : null,
                table: method === 'meja' ? (table?.token ?? null) : null, tableName: method === 'meja' ? (table?.name ?? null) : null,
                scheduledAt: scheduledAt.value === null ? null : wire(scheduledAt.value), total: q.total, group: groupToken.value,
            });
            remember(order);
            clearCart();
            dismissAll();
            if (isGroup) leaveGroup();
            go(`/pesanan/${order.token}`, { replace: true });
        } catch (error) {
            if (error instanceof ApiError && Object.keys(error.fields).length) setErrors(error.fields);
            failed(error);
            // Harga, stok, atau jam bisa berubah sejak halaman dibuka.
            if (error instanceof ApiError && error.status === 422) api.catalog().then((c) => (catalog.value = c)).catch(() => undefined);
        }
        setBusy(false);
    };

    const row = (label: string, value: number, minus = false) => value > 0 && <div className={minus ? 'hemat' : ''}><dt>{label}</dt><dd>{minus && '−'}{rupiah(value)}</dd></div>;
    const saved = q.rewardDiscount + q.voucherDiscount;

    return (
        <main className="halaman keranjang">
            <PageHead title={isGroup ? (group.value?.title ?? 'Pesan bareng') : 'Keranjang'} to="/menu" />
            <div className="dua-kolom">
                <div className="kolom">
                    <section className="blok">
                        {isGroup ? members.map((m) => (
                            <div key={m.id} className="bagian-orang"><h3>{m.name}<b>{rupiah(m.total)}</b></h3>
                                <ul>{q.lines.filter((l) => l.person === m.name).map((l, i) => <li key={i}><span>{l.quantity}x {l.product.name}<small>{[chosenText(l.product, l.options), l.note].filter(Boolean).join('. ')}</small></span><span>{rupiah(l.subtotal)}</span></li>)}</ul></div>
                        )) : <ul className="isi-keranjang">{known.value.map((line) => <CartRow key={line.id} line={line} />)}</ul>}
                        <a className="tautan-tambah" href={href(isGroup ? cartPath() : '/menu')}><Icon name={isGroup ? 'kembali' : 'tambah'} size={20} />{isGroup ? 'Kembali ke pesan bareng' : 'Tambah menu lain'}</a>
                    </section>
                    {!isGroup && <Extras />}
                    <section className="blok">
                        <h2>Diterima di mana?</h2>
                        <MethodSwitch />
                        <StoreButton plain />
                        {method === 'antar' && <Address error={errors.address ?? errors.area} />}
                        {method === 'antar' && q.distance !== null && <Notice icon="motor">Sekitar {distanceText(q.distance)}, ongkir {rupiah(q.deliveryFee)}. Jarak dan ongkirnya perkiraan.</Notice>}
                        {method === 'antar' && (store.value.grabUrl || store.value.gofoodUrl) && <p className="keterangan">Lebih suka lewat aplikasi? {store.value.grabUrl && <a href={store.value.grabUrl} target="_blank" rel="noopener">GrabFood</a>}{store.value.grabUrl && store.value.gofoodUrl && ' atau '}{store.value.gofoodUrl && <a href={store.value.gofoodUrl} target="_blank" rel="noopener">GoFood</a>}</p>}
                        {method === 'meja' && <TablePick error={errors.table} />}
                        <button type="button" className={`tombol-waktu ${errors.scheduledAt ? 'salah' : ''}`} onClick={() => setTimes(true)}>
                            <Icon name="jam" />
                            <span><strong>{scheduledAt.value !== null ? `${dateText(scheduledAt.value, now.value)} pukul ${clock(scheduledAt.value)}` : mustSchedule ? 'Pilih waktu' : 'Secepatnya'}</strong>
                                <span>{scheduledAt.value !== null ? (mustSchedule && scheduledAt.value === earliest.current ? `Paling awal. ${openNow.value.text}.` : 'Diracik mendekati waktunya') : mustSchedule ? openNow.value.text : `Sekitar ${q.wait[0]} sampai ${q.wait[1]} menit`}</span></span>
                            <b>Ubah</b>
                        </button>
                    </section>
                    <section className="blok">
                        <h2>Atas nama</h2>
                        <Field label="Nama" placeholder="Yang dipanggil barista" autoComplete="given-name" max={40} value={name} error={errors.name} onChange={(v) => patch({ name: v })} />
                        <Field label={method === 'meja' ? 'Nomor WhatsApp (boleh kosong)' : 'Nomor WhatsApp'} type="tel" placeholder="0812 3456 7890" autoComplete="tel" max={20} value={phone} error={errors.phone} hint="Hanya dipakai kalau ada masalah dengan pesananmu." onChange={(v) => patch({ phone: v })} />
                        <TextArea label="Catatan pesanan (boleh kosong)" max={200} value={note} onChange={setNote} placeholder={method === 'antar' ? 'Misalnya: titip di satpam' : 'Misalnya: ambil pakai mobil merah'} />
                    </section>
                </div>
                <div className="kolom lengket">
                    <section className="blok">
                        <h2>Bayar pakai</h2>
                        <Choices<Payment> name="bayar" legend="Cara bayar" className="bayar" value={payment} onChange={(p) => patch({ payment: p })} options={[
                            { value: 'qris', label: 'QRIS', hint: 'Semua bank dan dompet digital' },
                            { value: 'kasir', label: 'Di kasir', hint: method === 'antar' ? 'Tidak bisa untuk diantar' : 'Diracik setelah dibayar', disabled: method === 'antar' },
                        ]} />
                        <button type="button" className={`tombol-voucher ${voucher.value && !q.voucherProblem ? 'aktif' : ''}`} onClick={() => setVouchers(true)}>
                            <Icon name="tiket" />
                            <span><strong>{voucher.value ? voucher.value.code : 'Pakai voucher'}</strong>{voucher.value && <span>{q.voucherProblem ?? `Hemat ${rupiah(q.voucherDiscount)}`}</span>}</span>
                            <Icon name="kanan" size={20} />
                        </button>
                        {canReward && (
                            <label className="sakelar">
                                <span><strong>Pakai minuman gratis</strong><span>Kamu punya {member.value.rewards}. Nilainya sampai {rupiah(catalog.value.settings.reward_max)}.</span></span>
                                <input type="checkbox" role="switch" checked={withReward.value} onChange={(e) => (withReward.value = e.currentTarget.checked)} />
                            </label>
                        )}
                    </section>
                    <section className="blok ringkasan">
                        <dl>
                            <div><dt>{isGroup ? `${q.itemCount} barang, ${members.length} orang` : `${count.value} barang`}</dt><dd>{rupiah(q.subtotal)}</dd></div>
                            {row('Minuman gratis', q.rewardDiscount, true)}
                            {row(`Voucher ${voucher.value?.code ?? ''}`, q.voucherDiscount, true)}
                            {row('Ongkir', q.deliveryFee)}
                            <div className="total"><dt>Total</dt><dd>{rupiah(q.total)}</dd></div>
                        </dl>
                        {scheduledAt.value !== null && <p className="keterangan">{ARRIVES[method]} {dateText(scheduledAt.value, now.value).toLowerCase()} pukul {clock(scheduledAt.value)}.</p>}
                        {q.drinks > 0 && <p className="keterangan">{q.drinks - (q.rewardDiscount ? 1 : 0)} lampu di kartumu menyala setelah pesanan selesai.</p>}
                        {q.problems.map((p) => <Notice key={p} tone="awas">{p}</Notice>)}
                        <div className="kaki-bayar">
                            <WorkButton className="tombol-utama tombol-besar" busy={busy} onClick={submit}><span>{payment === 'qris' ? 'Bayar' : 'Pesan'}</span><b>{rupiah(q.total)}</b></WorkButton>
                            {saved > 0 && <small>Kamu hemat {rupiah(saved)}</small>}
                        </div>
                        {catalog.value.prototype && <p className="keterangan">Prototipe: pesanan tidak sampai ke gerai dan tidak ada uang yang berpindah.</p>}
                    </section>
                </div>
            </div>
            <TimeSheet open={times} onClose={() => setTimes(false)} />
            <VoucherSheet open={vouchers} onClose={() => setVouchers(false)} />
            <Footer small />
        </main>
    );
}
