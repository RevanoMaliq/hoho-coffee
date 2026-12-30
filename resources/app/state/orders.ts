import { computed, signal } from '@preact/signals-react';
import { api, ApiError } from '../api';
import { PREVIEW } from '../lib/mode';
import { read, write } from '../lib/storage';
import { chime } from '../lib/sound';
import type { Order, Status } from '../types';
import { loadMember } from './member';

/** Pesanan yang pernah dibuat dari ponsel ini, terbaru di depan. */
export const orders = signal<Order[]>(read<Order[]>('pesanan', []));
export const OPEN: Status[] = ['menunggu_bayar', 'diterima', 'diracik', 'siap', 'diantar'];
export const isOpen = (order: Pick<Order, 'status'>) => OPEN.includes(order.status);
export const activeOrders = computed(() => orders.value.filter(isOpen));
export const pastOrders = computed(() => orders.value.filter((o) => o.status === 'selesai'));

const TITLES: Partial<Record<Status, string>> = { diterima: 'Pesananmu masuk', diracik: 'Pesananmu sedang diracik', siap: 'Pesananmu siap', diantar: 'Kurir sedang ke tempatmu', selesai: 'Selamat menikmati' };

export function remember(order: Order) {
    const before = orders.value.find((o) => o.token === order.token);
    orders.value = [order, ...orders.value.filter((o) => o.token !== order.token)].sort((a, b) => Date.parse(b.createdAt) - Date.parse(a.createdAt)).slice(0, 20);
    write('pesanan', orders.value);
    if (before && before.status !== order.status) announce(order);
}

function announce(order: Order) {
    if (order.status === 'siap') {
        chime('siap');
        navigator.vibrate?.([120, 60, 120]);
    }
    if (order.status === 'selesai') loadMember();
    const title = TITLES[order.status];
    if (title && document.hidden && 'Notification' in window && Notification.permission === 'granted') {
        try {
            new Notification(`${order.label}: ${title}`, { body: order.status === 'siap' ? 'Sebutkan nomornya di tempat ambil.' : undefined, tag: order.token, icon: '/ikon/192.png' });
        } catch {
            // Sebagian ponsel hanya mengizinkan notifikasi dari service worker.
            navigator.serviceWorker?.ready.then((r) => r.showNotification(`${order.label}: ${title}`, { tag: order.token, icon: '/ikon/192.png', data: { url: `/pesanan/${order.token}` } })).catch(() => undefined);
        }
    }
}

export async function loadOrders() {
    try {
        const list = await api.orders();
        const known = new Set(list.map((o) => o.token));
        orders.value = [...list, ...orders.value.filter((o) => !known.has(o.token))].sort((a, b) => Date.parse(b.createdAt) - Date.parse(a.createdAt)).slice(0, 20);
        write('pesanan', orders.value);
    } catch {
        // Riwayat terakhir tetap tampil saat tidak ada sinyal.
    }
}

export async function refreshOrder(token: string): Promise<Order | null> {
    try {
        const order = await api.order(token);
        remember(order);

        return order;
    } catch (error) {
        if (error instanceof ApiError && error.status === 404) {
            orders.value = orders.value.filter((o) => o.token !== token);
            write('pesanan', orders.value);
        }
        throw error;
    }
}

/** Satu pengecek untuk semua pesanan aktif: tiap 5 detik saat dekat selesai, 12 detik saat masih lama. */
export function watchOrders() {
    let timer = 0;
    const tick = async () => {
        const active = activeOrders.value;
        if (!document.hidden || active.some((o) => o.status !== 'menunggu_bayar')) {
            for (const order of active.slice(0, 3)) await refreshOrder(order.token).catch(() => undefined);
        }
        const near = active.some((o) => !o.scheduledAt || Date.parse(o.scheduledAt) - Date.now() < 45 * 60_000);
        timer = window.setTimeout(tick, active.length ? (document.hidden ? 20_000 : PREVIEW ? 1500 : near ? 5000 : 12_000) : 15_000);
    };
    const hurry = () => {
        clearTimeout(timer);
        tick();
    };
    timer = window.setTimeout(tick, 1500);
    document.addEventListener('visibilitychange', () => !document.hidden && hurry());
    // Di halaman dua layar, layar barista memberi tahu ponsel di sebelahnya begitu ada yang berubah.
    addEventListener('message', (event) => event.source === parent && event.data === REFRESH && hurry());
}

/** Pesan dari layar barista ke ponsel di halaman dua layar. */
export const REFRESH = 'hoho:segarkan';

export const poke = (token: string) => refreshOrder(token).catch(() => undefined);
