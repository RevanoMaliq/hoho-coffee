import { useSignals } from '@preact/signals-react/runtime';
import { useEffect, useState } from 'react';
import { api, ApiError } from '../api';
import { Icon } from '../art/Icon';
import { rupiah } from '../lib/format';
import { PREVIEW } from '../lib/mode';
import { share } from '../lib/share';
import { resolveLines } from '../lib/pricing';
import { Art } from '../parts/Art';
import { CartRow } from '../parts/CartPanel';
import { Footer, PageHead } from '../parts/chrome';
import { StoreButton } from '../parts/StorePicker';
import { absolute, go, href } from '../router';
import { enterGroup, group, groupSaving, groupToken, known, leaveGroup, pushGroup } from '../state/cart';
import { catalog, chosenText, storeBySlug } from '../state/catalog';
import { patch, session, store } from '../state/session';
import { failed, toast } from '../state/ui';
import type { Group as GroupType, ItemInput } from '../types';
import { Empty, Field, Notice, WorkButton } from '../ui/controls';
import { Qr } from '../ui/Qr';

/** Isi satu orang, mis. "1x Americano (panas), 1x Suki Bowl". */
const contents = (items: ItemInput[]) => resolveLines(catalog.value, items).map((l) => {
    const text = chosenText(l.product, l.options).toLowerCase();

    return `${l.quantity}x ${l.product.name}${text && ` (${text})`}`;
}).join(', ');

export function GroupStart() {
    useSignals();
    const [name, setName] = useState(session.value.name);
    const [title, setTitle] = useState('');
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState<string | null>(null);
    const create = async () => {
        if (name.trim().length < 2) return setError('Isi namamu supaya teman-teman tahu siapa yang mengajak.');
        setBusy(true);
        try {
            const made = await api.createGroup({ store: store.value.slug, name: name.trim(), title: title.trim() || null });
            patch({ name: name.trim() });
            enterGroup(made);
            go(`/bareng/${made.token}`, { replace: true });
        } catch (e) {
            failed(e);
        }
        setBusy(false);
    };

    return (
        <main className="halaman sempit">
            <PageHead title="Pesan bareng"><p>Bagikan satu tautan. Semua orang memilih dari ponselnya sendiri, kamu yang membayar, dan tagihannya terbagi per orang.</p></PageHead>
            {groupToken.value && <Notice icon="orang" tone="baik">Kamu masih ikut satu pesan bareng. <a href={href(`/bareng/${groupToken.value}`)}>Buka</a></Notice>}
            <section className="blok">
                <StoreButton plain />
                <Field label="Namamu" placeholder="Nama panggilan" autoComplete="given-name" max={40} value={name} error={error} onChange={(v) => { setName(v); setError(null); }} />
                <Field label="Nama acaranya (boleh kosong)" placeholder="Misalnya: Rapat Selasa" max={60} value={title} onChange={setTitle} />
                <WorkButton className="tombol-utama tombol-besar" busy={busy} onClick={create}>Buat tautan</WorkButton>
            </section>
            <Footer small />
        </main>
    );
}

function Join({ value, onJoined }: { value: GroupType; onJoined: (g: GroupType) => void }) {
    useSignals();
    const [name, setName] = useState(session.value.name);
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState<string | null>(null);
    const host = value.members.find((m) => m.host)?.name;

    return (
        <section className="blok">
            <h2>{host} mengajakmu pesan bareng</h2>
            <p>Diambil dari HOHO {storeBySlug(value.store)?.name}. Pilih minumanmu sendiri, {host} yang membayar dulu.</p>
            <Field label="Namamu" placeholder="Supaya gelasnya tidak tertukar" autoComplete="given-name" max={40} value={name} error={error} onChange={(v) => { setName(v); setError(null); }} />
            <WorkButton className="tombol-utama tombol-besar" busy={busy} onClick={async () => {
                if (name.trim().length < 2) return setError('Isi namamu dulu.');
                setBusy(true);
                try {
                    const joined = await api.joinGroup(value.token, name.trim());
                    patch({ name: name.trim() });
                    enterGroup(joined);
                    onJoined(joined);
                    go('/menu');
                } catch (e) {
                    failed(e);
                }
                setBusy(false);
            }}>Ikut dan pilih minuman</WorkButton>
        </section>
    );
}

export function Group({ token }: { token: string }) {
    useSignals();
    const [value, setValue] = useState<GroupType | null>(group.value?.token === token ? group.value : null);
    const [error, setError] = useState<string | null>(null);
    const [busy, setBusy] = useState(false);
    const [showQr, setShowQr] = useState(false);
    const url = absolute(`/bareng/${token}`);

    useEffect(() => {
        let alive = true;
        const load = async () => {
            if (document.hidden) return;
            try {
                const next = await api.group(token);
                if (!alive) return;
                if (next.members.some((m) => m.me) && next.status !== 'dipesan') enterGroup(next);
                else if (groupToken.value === token) leaveGroup();
                setValue(next);
            } catch (e) {
                if (!(e instanceof ApiError) || e.status !== 404 || !alive) return;
                if (groupToken.value === token) leaveGroup();
                setError('Pesan bareng ini tidak ditemukan. Mungkin sudah lewat sehari.');
            }
        };
        load();
        const timer = setInterval(load, 4000);

        return () => {
            alive = false;
            clearInterval(timer);
        };
    }, [token]);

    // Perubahan dari keranjang langsung terlihat, tanpa menunggu pengecekan berikutnya.
    const shown = group.value?.token === token ? group.value : value;
    if (error) return <main className="halaman"><Empty page title="Sudah tidak ada"><p>{error}</p><a className="tombol tombol-utama" href={href('/bareng')}>Buat yang baru</a></Empty></main>;
    if (!shown) return <main className="halaman"><div className="muat" aria-label="Memuat pesan bareng" /></main>;

    const me = shown.members.find((m) => m.me);
    const filled = shown.members.filter((m) => m.items.length);
    const total = shown.members.reduce((n, m) => n + m.total, 0);
    const locked = shown.status !== 'terbuka';
    const invite = () => share({ title: shown.title, text: `${shown.title}: pilih minumanmu di sini`, url }, 'Tautan tersalin. Kirim ke grupmu.');
    const run = async (work: () => Promise<unknown>) => {
        setBusy(true);
        try {
            await work();
        } catch (e) {
            failed(e);
        }
        setBusy(false);
    };

    const invitation = PREVIEW ? (
        <Notice icon="orang">Teman-teman di pratinjau ini tiruan dan bergabung sendiri. Di website yang terpasang, kamu membagikan tautan atau kode QR ke grup, lalu semua memilih dari ponselnya.</Notice>
    ) : (
        <section className="blok undang">
            <h2>Ajak yang lain</h2>
            <div className="tautan-bareng"><code>{url.replace(/^https?:\/\//, '')}</code><button type="button" className="tombol tombol-utama" onClick={invite}><Icon name="bagikan" size={20} />Bagikan</button></div>
            {showQr ? <div className="qr-pindah"><Qr value={url} title="Kode QR pesan bareng" /></div> : <button type="button" className="tautan-tambah" onClick={() => setShowQr(true)}><Icon name="qr" size={20} />Tampilkan kode QR</button>}
        </section>
    );

    if (shown.status === 'dipesan') {
        return (
            <main className="halaman sempit">
                <PageHead title={shown.title} />
                <section className="blok"><h2>Sudah dipesan</h2><p>Minumannya sedang disiapkan di HOHO {storeBySlug(shown.store)?.name}.</p>{shown.order && <a className="tombol tombol-utama" href={href(`/pesanan/${shown.order}`)}>Lihat status pesanan</a>}</section>
            </main>
        );
    }

    return (
        <main className="halaman bareng">
            <PageHead title={shown.title}><p>HOHO {storeBySlug(shown.store)?.name}</p></PageHead>
            {!me ? <Join value={shown} onJoined={setValue} /> : (
                <div className="dua-kolom">
                    <div className="kolom">
                        {me.host && invitation}
                        <section className="blok">
                            <h2>Bagianmu</h2>
                            {known.value.length ? <ul className="isi-keranjang">{known.value.map((l) => <CartRow key={l.id} line={l} />)}</ul> : <p>Kamu belum memilih apa-apa.</p>}
                            {locked ? <Notice icon="kunci">Pilihan sudah dikunci untuk dibayar.</Notice> : <a className="tautan-tambah" href={href('/menu')}><Icon name="tambah" size={20} />{known.value.length ? 'Tambah lagi' : 'Pilih minuman'}</a>}
                            {!locked && known.value.length > 0 && !me.host && <WorkButton className={me.ready ? 'tombol-tipis' : 'tombol-utama'} busy={busy || groupSaving.value} onClick={() => run(() => pushGroup(!me.ready))}>{me.ready ? 'Ubah lagi pilihanku' : 'Sudah, ini pilihanku'}</WorkButton>}
                        </section>
                        {!me.host && invitation}
                    </div>
                    <div className="kolom lengket">
                        <section className="blok">
                            <h2>{filled.length} dari {shown.members.length} orang sudah memilih</h2>
                            <ul className="daftar-orang">
                                {shown.members.map((m) => (
                                    <li key={m.id}>
                                        <span className="orang-gelas">{resolveLines(catalog.value, m.items).slice(0, 3).map((l, i) => <Art key={i} art={l.product.art} kind={l.product.kind} photo={l.product.photo} sizes="60px" effects={l.options.flatMap((o) => o.effect ?? [])} />)}{!m.items.length && <i />}</span>
                                        <span><strong>{m.name}{m.me && ' (kamu)'}</strong><small>{m.items.length ? contents(m.items) : 'Masih memilih'}</small></span>
                                        {m.ready || (m.host && m.items.length > 0) ? <Icon name="centang" size={20} className="siap" /> : null}
                                        <b>{m.total > 0 && rupiah(m.total)}</b>
                                    </li>
                                ))}
                            </ul>
                            {me.host ? (
                                <>
                                    <WorkButton className="tombol-utama tombol-besar" busy={busy || groupSaving.value} disabled={!filled.length} onClick={() => run(async () => {
                                        const next = await api.lockGroup(token, true);
                                        enterGroup(next);
                                        group.value = next;
                                        go('/keranjang');
                                    })}><span>Kunci dan bayar</span><b>{rupiah(total)}</b></WorkButton>
                                    {locked && <button type="button" className="tombol tombol-teks" onClick={() => run(async () => (group.value = await api.lockGroup(token, false)))}>Buka lagi supaya bisa diubah</button>}
                                </>
                            ) : <p className="keterangan">{shown.members.find((m) => m.host)?.name} yang membayar. Tagihanmu {rupiah(me.total)}, belum termasuk potongan.</p>}
                            <button type="button" className="tombol tombol-teks" onClick={() => { leaveGroup(); go('/pesan'); toast('Kamu keluar dari pesan bareng.'); }}>Keluar dari pesan bareng</button>
                        </section>
                    </div>
                </div>
            )}
            <Footer small />
        </main>
    );
}
