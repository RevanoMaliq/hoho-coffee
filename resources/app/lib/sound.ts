/** Bunyi pendek dibuat langsung di peramban, tanpa berkas suara. */
let context: AudioContext | null = null;

const NOTES = { siap: [659, 784, 1047], baru: [784, 988], ketuk: [520] } as const;

export function chime(kind: keyof typeof NOTES) {
    try {
        context ??= new AudioContext();
        if (context.state === 'suspended') context.resume();
        const start = context.currentTime;
        NOTES[kind].forEach((frequency, i) => {
            const oscillator = context!.createOscillator();
            const gain = context!.createGain();
            const at = start + i * 0.14;
            oscillator.type = 'triangle';
            oscillator.frequency.value = frequency;
            gain.gain.setValueAtTime(0, at);
            gain.gain.linearRampToValueAtTime(kind === 'ketuk' ? 0.05 : 0.22, at + 0.02);
            gain.gain.exponentialRampToValueAtTime(0.001, at + 0.42);
            oscillator.connect(gain).connect(context!.destination);
            oscillator.start(at);
            oscillator.stop(at + 0.45);
        });
    } catch {
        // Peramban menolak suara sebelum layar disentuh. Tidak apa-apa.
    }
}

/** Ponsel hanya mengizinkan suara setelah disentuh, jadi disiapkan pada sentuhan pertama. */
export function unlockSound() {
    const unlock = () => {
        try {
            context ??= new AudioContext();
            context.resume();
        } catch {
            // Tidak mendukung suara.
        }
    };
    addEventListener('pointerdown', unlock, { once: true });
}
