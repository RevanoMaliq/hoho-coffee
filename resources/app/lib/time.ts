/* Semua jam memakai WIB, juga saat ponsel pembeli memakai zona waktu lain. */

const WIB = 7 * 3600_000;
export const DAYS = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
const MONTHS = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

export type Local = { date: string; weekday: number; minutes: number; hour: number };

/** Tanggal, hari (0 Senin sampai 6 Minggu), dan menit sejak tengah malam menurut WIB. */
export function local(at: number): Local {
    const d = new Date(at + WIB);
    const minutes = d.getUTCHours() * 60 + d.getUTCMinutes();

    return { date: d.toISOString().slice(0, 10), weekday: (d.getUTCDay() + 6) % 7, minutes, hour: minutes / 60 };
}

/** Awal hari WIB dari sebuah waktu, dalam milidetik. */
export const startOfDay = (at: number) => Math.floor((at + WIB) / 86400_000) * 86400_000 - WIB;

export const clock = (at: number | string) => {
    const { minutes } = local(typeof at === 'string' ? Date.parse(at) : at);

    return `${String(Math.floor(minutes / 60)).padStart(2, '0')}.${String(minutes % 60).padStart(2, '0')}`;
};

export const minutesText = (minutes: number) => {
    const m = ((minutes % 1440) + 1440) % 1440;

    return `${String(Math.floor(m / 60)).padStart(2, '0')}.${String(m % 60).padStart(2, '0')}`;
};

/** "31 Desember" */
export function dayMonth(at: number): string {
    const d = new Date(at + WIB);

    return `${d.getUTCDate()} ${MONTHS[d.getUTCMonth()]}`;
}

export function dateText(at: number | string, now = Date.now()): string {
    const t = typeof at === 'string' ? Date.parse(at) : at;
    const days = Math.round((startOfDay(t) - startOfDay(now)) / 86400_000);
    if (days === 0) return 'Hari ini';
    if (days === 1) return 'Besok';
    if (days === -1) return 'Kemarin';

    return `${DAYS[local(t).weekday]}, ${dayMonth(t)}`;
}

/** Bentuk yang dikirim ke server: "2026-12-29 14:30" menurut WIB. */
export const wire = (at: number) => new Date(at + WIB).toISOString().slice(0, 16).replace('T', ' ');

export const minutesUntil = (iso: string | null, now: number) => (iso ? Math.ceil((Date.parse(iso) - now) / 60_000) : null);
