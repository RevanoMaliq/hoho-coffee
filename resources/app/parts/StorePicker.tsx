import { useSignals } from '@preact/signals-react/runtime';
import { useState } from 'react';
import { Icon } from '../art/Icon';
import { distanceText, locate } from '../lib/geo';
import { openState } from '../lib/hours';
import { waitRange } from '../lib/pricing';
import { catalog, now } from '../state/catalog';
import { chooseMethod, chooseStore, distances, hasPlace, METHODS, patch, session, store, storesByDistance } from '../state/session';
import { count, groupToken } from '../state/cart';
import { failed, sheet, toast } from '../state/ui';
import type { Method, Store } from '../types';
import { Choices, Notice, WorkButton } from '../ui/controls';
import { Sheet } from '../ui/Sheet';

/** Mencari gerai terdekat dari lokasi ponsel atau dari kecamatan. */
export function NearMe({ onDone }: { onDone?: () => void }) {
    useSignals();
    const [busy, setBusy] = useState(false);
    const place = session.value.place;

    return (
        <div className="dekat">
            <WorkButton className="tombol-tipis" busy={busy} onClick={async () => {
                setBusy(true);
                try {
                    const [lat, lng] = await locate();
                    patch({ place: { ...place, area: null, lat, lng } });
                    onDone?.();
                } catch (error) {
                    failed(error);
                }
                setBusy(false);
            }}><Icon name="bidik" size={20} />Lokasiku</WorkButton>
            <label className="pilih-daerah">
                <span className="tersembunyi">Atau pilih kecamatan</span>
                <select value={place.area ?? ''} onChange={(e) => {
                    patch({ place: { ...place, area: e.currentTarget.value || null, lat: null, lng: null } });
                    onDone?.();
                }}>
                    <option value="">{place.lat !== null ? 'Memakai lokasi ponsel' : 'Pilih kecamatan'}</option>
                    {Object.keys(catalog.value.areas).map((area) => <option key={area}>{area}</option>)}
                </select>
                <Icon name="bawah" size={18} />
            </label>
        </div>
    );
}

export function StoreLine({ target }: { target: Store }) {
    useSignals();
    const state = openState(target, now.value);
    const km = distances.value.get(target.slug);
    const [from] = waitRange(catalog.value, target, 1, false);

    return (
        <span className="gerai-info">
            <span className={state.tone}>{state.text}</span>
            {km != null && <span>{distanceText(km)}</span>}
            {state.takesOrders && <span>siap {from} menit</span>}
        </span>
    );
}

export function StoreSheet() {
    useSignals();
    const open = sheet.value === 'gerai';
    const close = () => (sheet.value = null);
    const method = session.value.method;

    return (
        <Sheet open={open} onClose={close} title="Pilih gerai">
            <MethodSwitch />
            <NearMe />
            {hasPlace.value && <Notice icon="pin">Jaraknya perkiraan, dihitung di ponselmu.</Notice>}
            <ul className="daftar-gerai">
                {storesByDistance.value.map((s) => {
                    const fits = (method !== 'meja' || s.dineIn) && (method !== 'antar' || s.delivery);

                    return (
                        <li key={s.slug}>
                            <button type="button" className={s.slug === store.value.slug ? 'terpilih' : ''} onClick={() => {
                                if (groupToken.value) return toast('Gerai pesan bareng dipilih oleh pembuatnya.');
                                const changed = s.slug !== store.value.slug && count.value > 0;
                                chooseStore(s.slug);
                                close();
                                if (changed) toast(`Pindah ke ${s.name}. Isi keranjangmu tetap ada.`);
                            }}>
                                <strong>{s.name}</strong>
                                <span>{s.address}</span>
                                <StoreLine target={s} />
                                {!fits && <em>Tidak melayani {METHODS[method].name.toLowerCase()}, jadi berganti ke ambil sendiri.</em>}
                                <Icon name={s.slug === store.value.slug ? 'centang' : 'kanan'} />
                            </button>
                        </li>
                    );
                })}
            </ul>
        </Sheet>
    );
}

/** Ambil, antar, atau di meja. Langkah pertama, sama seperti alur Fore. */
export function MethodSwitch({ large }: { large?: boolean }) {
    useSignals();
    return (
        <Choices<Method>
            name="cara" legend="Cara menerima pesanan" className={large ? 'cara besar' : 'cara'} value={session.value.method} onChange={(m) => chooseMethod(m, groupToken.value !== null)}
            options={(Object.keys(METHODS) as Method[]).map((m) => ({ value: m, label: <><Icon name={METHODS[m].icon} size={large ? 30 : 20} />{METHODS[m].short}</> }))}
        />
    );
}

const VERBS: Record<Method, string> = { ambil: 'Ambil di', antar: 'Antar dari', meja: 'Di meja,' };

/** Baris gerai yang membuka daftar gerai. `plain` dipakai bila cara menerimanya sudah tertulis di dekatnya. */
export function StoreButton({ className: cls, plain }: { className?: string; plain?: boolean }) {
    useSignals();
    const { method } = session.value;
    const table = method === 'meja' ? session.value.table : null;
    const name = table ? `${store.value.name}, meja ${table.name}` : plain ? store.value.name : `${VERBS[method]} ${store.value.name}`;

    return (
        <button type="button" className={`tombol-gerai ${cls ?? ''}`} onClick={() => (sheet.value = 'gerai')}>
            <Icon name="pin" />
            <span><strong>{name}</strong><StoreLine target={store.value} /></span>
            <Icon name="bawah" size={20} />
        </button>
    );
}
