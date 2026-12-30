/** Penyimpanan di ponsel. Mode penyamaran tertentu menolaknya, jadi selalu ada cadangan di memori. */
const memory = new Map<string, string>();

export function read<T>(key: string, fallback: T): T {
    try {
        const raw = localStorage.getItem(`hoho:${key}`) ?? memory.get(key);

        return raw === undefined || raw === null ? fallback : (JSON.parse(raw) as T);
    } catch {
        return memory.has(key) ? (JSON.parse(memory.get(key)!) as T) : fallback;
    }
}

export function write(key: string, value: unknown): void {
    const raw = JSON.stringify(value);
    memory.set(key, raw);
    try {
        localStorage.setItem(`hoho:${key}`, raw);
    } catch {
        // Tetap tersimpan di memori selama halaman terbuka.
    }
}

/** Kunci acak 256 bit yang menjadi identitas ponsel ini, pengganti akun. */
export function deviceKey(): string {
    let key = read<string>('perangkat', '');
    if (!/^[a-f0-9]{64}$/.test(key)) {
        key = Array.from(crypto.getRandomValues(new Uint8Array(32)), (b) => b.toString(16).padStart(2, '0')).join('');
        write('perangkat', key);
    }

    return key;
}
