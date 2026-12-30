import type { Settings, Store } from '../types';
import { DAYS, dayMonth, local, minutesText, startOfDay } from './time';

const MINUTE = 60_000;
const DAY = 86400_000;

/** Jam kerja untuk satu hari dalam milidetik, atau null bila libur. Tutup lewat tengah malam tetap ikut hari bukanya. */
export function shiftOn(store: Store, dayStart: number): [number, number] | null {
    const { weekday, date } = local(dayStart);
    const hours = store.week[weekday];
    if (!hours || store.closures.includes(date)) return null;

    return [dayStart + hours[0] * MINUTE, dayStart + hours[1] * MINUTE];
}

export function shiftAt(store: Store, at: number): [number, number] | null {
    const today = startOfDay(at);
    for (const day of [today - DAY, today]) {
        const shift = shiftOn(store, day);
        if (shift && at >= shift[0] && at < shift[1]) return shift;
    }

    return null;
}

export const isPaused = (store: Store, at: number) => store.pausedUntil !== null && Date.parse(store.pausedUntil) > at;

/** "sebentar" berarti masih buka, tetapi pembeli perlu tahu: hampir tutup atau sedang jeda. */
export type OpenState = { open: boolean; takesOrders: boolean; tone: 'buka' | 'sebentar' | 'tutup'; text: string; short: string };

export function openState(store: Store, at: number): OpenState {
    const shift = shiftAt(store, at);
    if (shift) {
        const closes = minutesText(local(shift[1]).minutes);
        if (isPaused(store, at)) {
            const until = minutesText(local(Date.parse(store.pausedUntil!)).minutes);

            return { open: true, takesOrders: false, tone: 'sebentar', text: `Pesanan ditutup sebentar sampai ${until}`, short: `Jeda sampai ${until}` };
        }
        const left = Math.ceil((shift[1] - at) / MINUTE);
        const soon = left <= 45;

        return { open: true, takesOrders: true, tone: soon ? 'sebentar' : 'buka', text: soon ? `Tutup ${left} menit lagi` : `Buka sampai ${closes}`, short: `Buka sampai ${closes}` };
    }
    for (let i = 0; i <= 14; i++) {
        const next = shiftOn(store, startOfDay(at) + i * DAY);
        if (next && next[0] > at) {
            const time = minutesText(local(next[0]).minutes);
            const day = i === 0 ? '' : i === 1 ? 'besok ' : i < 7 ? `${DAYS[local(next[0]).weekday]} ` : `${dayMonth(next[0])} `;

            return { open: false, takesOrders: false, tone: 'tutup', text: `Tutup, buka ${day}pukul ${time}`, short: `Buka ${day}${time}` };
        }
    }

    return { open: false, takesOrders: false, tone: 'tutup', text: 'Sedang tutup', short: 'Sedang tutup' };
}

/** Pilihan waktu untuk pesanan terjadwal, dikelompokkan per hari. Aturannya sama dengan App\Services\Slots. */
export function slots(store: Store, settings: Settings, at: number, extraMinutes = 0): { day: number; times: number[] }[] {
    const step = Math.max(5, settings.slot_minutes) * MINUTE;
    const first = at + Math.max(25, extraMinutes) * MINUTE;
    const result: { day: number; times: number[] }[] = [];
    for (let i = -1; i <= settings.days_ahead; i++) {
        const day = startOfDay(at) + i * DAY;
        const shift = shiftOn(store, day);
        if (!shift) continue;
        const times: number[] = [];
        for (let t = Math.ceil(Math.max(first, shift[0] + 15 * MINUTE) / step) * step; t <= shift[1] - 15 * MINUTE; t += step) times.push(t);
        if (times.length) result.push({ day, times });
    }

    return result;
}
