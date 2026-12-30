/* Cahaya di gerai menurut jam. Setiap suasana punya satu gambar, dan di antara dua suasana gambarnya dileburkan. */

export const PHASES = ['pagi-tutup', 'siang', 'sore', 'malam', 'malam-tutup'] as const;
export type Phase = (typeof PHASES)[number];

const DAY = 1440;
const DAWN = 330;
const AFTERNOON = 930;
const DUSK = 1070;

/** `opens` dan `closes` dalam menit sejak tengah malam. Tutup lewat tengah malam lebih dari 1440. */
export function phaseOf(minutes: number, opens: number, closes: number): Phase {
    const m = ((minutes % DAY) + DAY) % DAY;
    const open = (m >= opens && m < closes) || m + DAY < closes;
    const light = m >= DAWN && m < AFTERNOON ? 'siang' : m >= AFTERNOON && m < DUSK ? 'sore' : 'malam';
    if (open) return light;

    return light === 'malam' ? 'malam-tutup' : 'pagi-tutup';
}

/** Suasana yang terlihat pada satu jam, beserta kepekatannya, dari lapisan paling bawah. */
export function blend(minutes: number, opens: number, closes: number, spread = 26): { phase: Phase; opacity: number }[] {
    const samples = 13;
    const counts = new Map<Phase, number>();
    for (let i = 0; i < samples; i++) {
        const phase = phaseOf(minutes + (i / (samples - 1) - 0.5) * 2 * spread, opens, closes);
        counts.set(phase, (counts.get(phase) ?? 0) + 1);
    }
    let sum = 0;

    // Lapisan ke-n menutupi semua yang di bawahnya, jadi kepekatannya dihitung dari jumlah sejauh ini.
    return PHASES.filter((p) => counts.has(p)).map((phase) => {
        sum += counts.get(phase)!;

        return { phase, opacity: counts.get(phase)! / sum };
    });
}

export const greeting = (hour: number) => (hour >= 4 && hour < 10.5 ? 'pagi' : hour >= 10.5 && hour < 15 ? 'siang' : hour >= 15 && hour < 18 ? 'sore' : 'malam');
