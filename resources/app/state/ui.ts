import { signal } from '@preact/signals-react';

export type Toast = { id: number; text: string; tone?: 'biasa' | 'baik' | 'salah'; action?: { label: string; run: () => void } };
export const toasts = signal<Toast[]>([]);
let next = 1;

export function toast(text: string, options: Omit<Toast, 'id' | 'text'> = {}) {
    const id = next++;
    // Hanya kabar terbaru yang penting. Yang lama digantikan supaya menunya tidak tertutup.
    toasts.value = [{ id, text, ...options }];
    setTimeout(() => dismiss(id), options.action ? 5000 : 3200);
}

export const dismiss = (id: number) => {
    toasts.value = toasts.value.filter((t) => t.id !== id);
};

export const dismissAll = () => {
    toasts.value = [];
};

export const failed = (error: unknown) => toast(error instanceof Error ? error.message : 'Ada yang tidak beres. Coba lagi.', { tone: 'salah' });

/** Lembar yang bisa dibuka dari halaman mana pun. */
export const sheet = signal<'gerai' | null>(null);

/** Baris keranjang yang sedang diracik ulang. */
export const editing = signal<string | null>(null);
