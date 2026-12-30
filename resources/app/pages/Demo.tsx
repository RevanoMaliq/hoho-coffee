import { useSignals } from '@preact/signals-react/runtime';
import { useEffect, useMemo, useRef, useState } from 'react';
import { api } from '../api';
import { Icon } from '../art/Icon';
import { pageSource, PHONE_FRAME, PREVIEW } from '../lib/mode';
import { Board, type BoardSource } from '../parts/Board';
import { absolute, href } from '../router';
import { orders, poke, REFRESH } from '../state/orders';
import { read } from '../lib/storage';
import { failed } from '../state/ui';
import type { Order } from '../types';
import { NotFound } from './misc';
import { catalog } from '../state/catalog';

/** Dua sisi sekaligus: ponsel pembeli di kiri, layar barista di kanan. Dibuat untuk presentasi ke pemilik. */
export function Demo() {
    useSignals();
    const [side, setSide] = useState<'ponsel' | 'barista'>('ponsel');
    const phone = useRef<HTMLIFrameElement>(null);
    // Di pratinjau, isi bingkainya adalah berkas ini juga, jadi tidak perlu memuat apa pun lagi.
    const [content, setContent] = useState<string>();
    useEffect(() => {
        if (PREVIEW) pageSource().then(setContent);
    }, []);
    // Pesanan dibuat di dalam bingkai ponsel, jadi daftarnya dibaca dari penyimpanan bersama.
    const source = useMemo<BoardSource>(() => ({
        load: () => {
            const stored = read<Order[]>('pesanan', []);
            const tokens = new Set([...stored, ...orders.value].filter((o) => Date.now() - Date.parse(o.createdAt) < 86400_000).map((o) => o.token));

            return api.board([...tokens].slice(0, 30));
        },
        act: async (token, action, data) => {
            await api.act(token, action, data?.item);
            poke(token);
            phone.current?.contentWindow?.postMessage(REFRESH, '*');
        },
    }), []);
    if (!catalog.value.prototype) return <NotFound />;

    return (
        <main className="demo">
            <header className="demo-kepala">
                <div><h1>Satu pesanan, dua layar</h1><p>Pesan dari ponsel di sebelah kiri, lalu racik di layar barista. Statusnya berubah di kedua sisi.</p></div>
                <a className="tombol tombol-tipis" href={href('/pesan')}><Icon name="tutup" size={20} />Tutup</a>
            </header>
            <div className="demo-tab" role="tablist">
                <button type="button" role="tab" aria-selected={side === 'ponsel'} onClick={() => setSide('ponsel')}>Ponsel pembeli</button>
                <button type="button" role="tab" aria-selected={side === 'barista'} onClick={() => setSide('barista')}>Layar barista</button>
            </div>
            <div className="demo-isi" data-sisi={side}>
                <div className="demo-ponsel"><iframe ref={phone} name={PHONE_FRAME} {...(PREVIEW ? { srcDoc: content } : { src: absolute('/menu') })} title="Aplikasi pembeli" /></div>
                <div className="demo-barista"><Board source={source} every={2000} empty="Buat pesanan dari ponsel, nanti muncul di sini" onError={(m) => failed(new Error(m))} /></div>
            </div>
        </main>
    );
}
