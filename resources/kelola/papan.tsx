import { useCallback, useEffect, useMemo, useState } from 'react';
import { createRoot } from 'react-dom/client';
import { Icon } from '../app/art/Icon';
import { chime } from '../app/lib/sound';
import { read, write } from '../app/lib/storage';
import { clock } from '../app/lib/time';
import { Board, type BoardSource } from '../app/parts/Board';
import { embedded, catalog } from '../app/state/catalog';
import type { BoardData } from '../app/types';
import { kabari, kirim } from './bantu';

type Alamat = { isi: string; aksi: string; jeda: string; contoh: string | null; judul: string };

function Papan({ alamat }: { alamat: Alamat }) {
    const [info, setInfo] = useState<BoardData | null>(null);
    const [again, setAgain] = useState(0);
    const [sound, setSound] = useState(() => read('bunyi', true));
    const [menu, setMenu] = useState(false);
    const [filling, setFilling] = useState(false);
    const source = useMemo<BoardSource>(() => ({
        load: () => kirim<BoardData>(alamat.isi),
        act: async (token, action, data) => {
            await kirim(alamat.aksi.replace('TOKEN', token), { action, ...data });
        },
    }), []);
    const onData = useCallback((data: BoardData) => setInfo(data), []);

    useEffect(() => {
        if (!menu) return;
        const close = (event: Event) => {
            if (event instanceof KeyboardEvent ? event.key === 'Escape' : !(event.target as Element).closest('.pilih-jeda')) setMenu(false);
        };
        document.addEventListener('pointerdown', close);
        document.addEventListener('keydown', close);

        return () => {
            document.removeEventListener('pointerdown', close);
            document.removeEventListener('keydown', close);
        };
    }, [menu]);

    const pause = async (minutes: number) => {
        setMenu(false);
        try {
            await kirim(alamat.jeda, { minutes });
            kabari(minutes ? `Website tidak menerima pesanan ${minutes} menit.` : 'Website menerima pesanan lagi.');
            setAgain((n) => n + 1);
        } catch (error) {
            kabari((error as Error).message);
        }
    };
    const fill = async () => {
        setFilling(true);
        await kirim(alamat.contoh!, {}).catch((error) => kabari(error.message));
        setAgain((n) => n + 1);
        setFilling(false);
    };
    const toggleSound = () => {
        write('bunyi', !sound);
        setSound(!sound);
        if (!sound) chime('baru');
    };
    const full = () => (document.fullscreenElement ? document.exitFullscreen() : document.documentElement.requestFullscreen?.());
    const paused = info?.store?.pausedUntil;

    return (
        <div className="layar-papan">
            <div className="papan-alat">
                <h1>
                    {alamat.judul}
                    <small>{info ? `${info.store!.status.text}. Tunggu ${info.wait![0]} sampai ${info.wait![1]} menit, ${info.doneToday} pesanan selesai hari ini.` : 'Memuat antrean…'}</small>
                </h1>
                {alamat.contoh && <button type="button" className={`tombol ${filling ? 'sibuk' : ''}`} disabled={filling} onClick={fill}><Icon name="ulang" /><b>Isi <span>antrean </span>contoh</b></button>}
                <button type="button" className="tombol" aria-pressed={sound} aria-label={sound ? 'Bunyi nyala' : 'Bunyi mati'} onClick={toggleSound}><Icon name={sound ? 'pengeras' : 'senyap'} /><span>{sound ? 'Bunyi nyala' : 'Bunyi mati'}</span></button>
                {!paused && (
                    <div className="pilih-jeda">
                        <button type="button" className="tombol" aria-expanded={menu} onClick={() => setMenu(!menu)}><Icon name="jeda" />Jeda</button>
                        {menu && <div><p>Pembeli tidak bisa memesan sampai waktunya habis. Terbuka lagi sendiri.</p>{[15, 30, 60].map((m) => <button key={m} type="button" onClick={() => pause(m)}>{m} menit</button>)}</div>}
                    </div>
                )}
                <button type="button" className="tombol hanya-lebar" onClick={full}><Icon name="penuh" />Layar penuh</button>
            </div>
            {paused && <div className="papan-jeda" role="status"><Icon name="jeda" /><span>Website tidak menerima pesanan sampai pukul {clock(paused)}.</span><button type="button" className="tombol tombol-kecil" onClick={() => pause(0)}>Buka sekarang</button></div>}
            <Board source={source} sound={sound} onData={onData} onError={kabari} trigger={again} />
        </div>
    );
}

const node = document.getElementById('papan');
if (node) {
    catalog.value = embedded()!;
    node.replaceChildren();
    createRoot(node).render(<Papan alamat={JSON.parse(node.dataset.alamat!)} />);
}
