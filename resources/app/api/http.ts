import { deviceKey } from '../lib/storage';
import type { Catalog, Group, Member, Order } from '../types';
import { ApiError, type Api } from './index';

async function call<T>(method: string, path: string, body?: unknown): Promise<T> {
    let response: Response;
    try {
        response = await fetch(`/api/${path}`, {
            method,
            headers: { Accept: 'application/json', 'X-Perangkat': deviceKey(), ...(body === undefined ? {} : { 'Content-Type': 'application/json' }) },
            body: body === undefined ? undefined : JSON.stringify(body),
            signal: AbortSignal.timeout(20_000),
        });
    } catch {
        throw new ApiError(navigator.onLine === false ? 'Ponselmu sedang tidak tersambung ke internet.' : 'Server belum menjawab. Coba lagi sebentar.');
    }
    const data = await response.json().catch(() => null);
    if (!response.ok) {
        const fields = Object.fromEntries(Object.entries((data?.errors ?? {}) as Record<string, string[]>).map(([key, messages]) => [key, messages[0]]));
        const fallback = response.status === 429 ? 'Terlalu banyak percobaan. Tunggu satu menit, lalu coba lagi.' : response.status === 404 ? 'Yang kamu cari tidak ditemukan.' : 'Ada gangguan di server. Coba lagi sebentar.';
        throw new ApiError(Object.values(fields)[0] ?? (response.status < 500 && response.status !== 404 && data?.message) ?? fallback, response.status, fields);
    }

    return data as T;
}

const id = encodeURIComponent;

export const httpApi: Api = {
    catalog: () => call<Catalog>('GET', 'awal'),
    table: (token) => call('GET', `meja/${id(token)}`),
    member: () => call<Member>('GET', 'saya'),
    orders: async () => (await call<{ orders: Order[] }>('GET', 'pesanan')).orders,
    order: (token) => call<Order>('GET', `pesanan/${id(token)}`),
    place: (data) => call<Order>('POST', 'pesanan', data),
    payDemo: (token) => call<Order>('POST', `pesanan/${id(token)}/bayar-contoh`),
    dueDemo: (token) => call<Order>('POST', `pesanan/${id(token)}/waktunya-contoh`),
    cancel: (token) => call<Order>('POST', `pesanan/${id(token)}/batal`),
    feedback: (token, data) => call<Order>('POST', `pesanan/${id(token)}/pendapat`, data),
    createGroup: (data) => call<Group>('POST', 'bareng', data),
    group: (token) => call<Group>('GET', `bareng/${id(token)}`),
    joinGroup: (token, name) => call<Group>('POST', `bareng/${id(token)}/ikut`, { name }),
    fillGroup: (token, items, ready) => call<Group>('PUT', `bareng/${id(token)}/isi`, { items, ready }),
    lockGroup: (token, locked) => call<Group>('PUT', `bareng/${id(token)}/kunci`, { locked }),
    board: (tokens) => call('POST', 'demo/papan', { tokens }),
    act: async (token, action, item) => {
        await call('POST', `demo/pesanan/${id(token)}`, { action, item });
    },
};
