import { toast } from '../state/ui';

async function copy(text: string): Promise<boolean> {
    try {
        await navigator.clipboard.writeText(text);

        return true;
    } catch {
        // Tanpa https peramban tidak menyediakan papan klip, jadi disalin dengan cara lama.
        const field = document.createElement('textarea');
        field.value = text;
        field.style.cssText = 'position:fixed;opacity:0';
        document.body.append(field);
        field.select();
        const done = document.execCommand('copy');
        field.remove();

        return done;
    }
}

/** Membuka menu bagikan milik ponsel. Di komputer, tautannya disalin. */
export async function share(data: { title?: string; text?: string; url?: string }, copied: string): Promise<void> {
    if (navigator.share) return navigator.share(data).catch(() => undefined);
    if (await copy(data.url ?? data.text ?? '')) toast(copied, { tone: 'baik' });
    else toast('Tidak bisa menyalin otomatis. Tekan lama tulisannya, lalu pilih salin.', { tone: 'salah' });
}
