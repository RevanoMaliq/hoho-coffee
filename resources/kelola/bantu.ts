/* Alat kecil yang dipakai semua halaman panel. */

export const pilih = <T extends Element = HTMLElement>(selector: string, dari: ParentNode = document) => dari.querySelector<T>(selector);
export const semua = <T extends Element = HTMLElement>(selector: string, dari: ParentNode = document) => [...dari.querySelectorAll<T>(selector)];

const token = () => pilih<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '';

/** Mengirim ke server dan melempar pesan yang bisa langsung dibaca orang. */
export async function kirim<T = unknown>(url: string, body?: unknown, method = body === undefined ? 'GET' : 'POST'): Promise<T> {
    let response: Response;
    try {
        response = await fetch(url, {
            method,
            headers: { Accept: 'application/json', 'X-CSRF-TOKEN': token(), ...(body === undefined ? {} : { 'Content-Type': 'application/json' }) },
            body: body === undefined ? undefined : JSON.stringify(body),
            signal: AbortSignal.timeout(20_000),
        });
    } catch {
        throw new Error('Sambungan terputus. Periksa internetnya, lalu coba lagi.');
    }
    if ([401, 419].includes(response.status)) {
        location.reload();
        throw new Error('Sesi berakhir. Halaman dimuat ulang.');
    }
    const data = await response.json().catch(() => null);
    if (!response.ok) {
        const first = Object.values((data?.errors ?? {}) as Record<string, string[]>)[0]?.[0];
        throw new Error(first ?? (response.status < 500 && data?.message) ?? 'Server sedang bermasalah. Coba lagi sebentar.');
    }

    return data as T;
}

let timer = 0;

/** Kabar singkat di bawah layar. Yang baru menggantikan yang lama. */
export function kabari(text: string, action?: { label: string; href?: string; run?: () => void }) {
    const box = pilih('#kabar');
    if (!box) return;
    const span = document.createElement('span');
    span.textContent = text;
    box.replaceChildren(span);
    if (action) {
        const button = document.createElement(action.href ? 'a' : 'button');
        button.textContent = action.label;
        if (action.href) (button as HTMLAnchorElement).href = action.href;
        else button.addEventListener('click', () => { action.run?.(); tutup(); });
        box.append(button);
    }
    box.classList.add('tampil');
    clearTimeout(timer);
    timer = window.setTimeout(tutup, action ? 9000 : 4500);
}
const tutup = () => pilih('#kabar')?.classList.remove('tampil');

export const angkaDari = (text: string) => Number(text.replace(/\D/g, '')) || 0;
export const ribuan = (n: number) => n.toLocaleString('id-ID');
