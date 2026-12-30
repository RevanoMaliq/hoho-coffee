import { computed, signal } from '@preact/signals-react';
import { flushSync } from 'react-dom';
import { inPhoneFrame, PREVIEW as HASH } from './lib/mode';

/*
 * Perute kecil. Di Laravel alamatnya biasa (/menu), di pratinjau satu berkas memakai tanda pagar (#/menu).
 * Lembar geser (sheet) ikut masuk riwayat, jadi tombol kembali di Android menutup lembarnya dulu.
 */
type State = { key: number; depth: number; to: string; sheet?: boolean };
let counter = Date.now();
const scrolls = new Map<number, number>();
const sheets: (() => void)[] = [];

const FIRST = HASH && inPhoneFrame ? '/menu' : '/';
/** Berkas yang dibuka di dalam penampil lain dilarang mengubah alamatnya, jadi halamannya dicatat di riwayat saja. */
const fixedUrl = HASH && (() => {
    try {
        history.replaceState(history.state, '', location.hash || `#${FIRST}`);

        return false;
    } catch {
        return true;
    }
})();
const readUrl = () => (fixedUrl ? ((history.state as State | null)?.to ?? FIRST) : HASH ? location.hash.slice(1) || FIRST : location.pathname + location.search);
const url = signal(readUrl());

export const path = computed(() => url.value.split('?')[0].replace(/(.)\/$/, '$1'));
export const query = computed(() => new URLSearchParams(url.value.split('?')[1] ?? ''));

/** Cara alamat ditulis di atribut href. */
export const href = (to: string) => (HASH ? `#${to}` : to);
/** Alamat lengkap untuk dibagikan. */
export const absolute = (to: string) => (HASH ? `${location.href.split('#')[0]}#${to}` : location.origin + to);

const stateKey = () => (history.state as State | null)?.key ?? 0;
const depth = () => (history.state as State | null)?.depth ?? 0;

const calm = () => matchMedia('(prefers-reduced-motion: reduce)').matches;

const inMenu = (to: string) => to.startsWith('/menu');

function transition(update: () => void, to: string) {
    const doc = document as Document & { startViewTransition?: (cb: () => void) => { finished: Promise<void> } };
    // Membuka lembar racik di atas menu bukan pindah halaman.
    if (!doc.startViewTransition || calm() || document.hidden || (inMenu(to) && inMenu(url.value))) return flushSync(update);
    // Halaman barunya harus sudah tergambar sebelum difoto peramban.
    doc.startViewTransition(() => flushSync(update)).finished.catch(() => undefined);
}

export function go(to: string, options: { replace?: boolean; keepScroll?: boolean } = {}) {
    if (to === url.value && !sheets.length) return window.scrollTo({ top: 0, behavior: calm() ? 'auto' : 'smooth' });
    scrolls.set(stateKey(), window.scrollY);
    const overSheet = sheets.length > 0;
    const state: State = { key: ++counter, depth: depth() + (options.replace || overSheet ? 0 : 1), to };
    history[options.replace || overSheet ? 'replaceState' : 'pushState'](state, '', fixedUrl ? undefined : href(to));
    const closing = sheets.splice(0);
    const fromMenu = inMenu(url.value);
    transition(() => {
        closing.forEach((close) => close());
        url.value = readUrl();
        if (!options.keepScroll && !(inMenu(to) && fromMenu)) window.scrollTo({ top: 0, behavior: 'instant' });
    }, to);
}

/** Kembali ke halaman sebelumnya di aplikasi ini. Bila dibuka langsung dari tautan, pergi ke halaman pengganti. */
export function back(fallback: string) {
    if (depth() > 0) history.back();
    else go(fallback, { replace: true });
}

/** Didaftarkan lembar geser saat terbuka. Mengembalikan fungsi untuk menutupnya. */
export function openSheet(close: () => void): () => void {
    const wrapped = () => close();
    sheets.push(wrapped);
    history.pushState({ key: ++counter, depth: depth() + 1, to: readUrl(), sheet: true } satisfies State, '');

    return () => {
        const at = sheets.lastIndexOf(wrapped);
        if (at < 0) return;
        if (at === sheets.length - 1) history.back();
        else sheets.splice(at, 1);
    };
}

export function startRouter() {
    history.scrollRestoration = 'manual';
    history.replaceState({ key: ++counter, depth: 0, to: readUrl() } satisfies State, '');
    addEventListener('popstate', () => {
        const sheet = sheets.pop();
        if (sheet) return sheet();
        const to = scrolls.get(stateKey()) ?? 0;
        transition(() => {
            url.value = readUrl();
            requestAnimationFrame(() => window.scrollTo(0, to));
            setTimeout(() => window.scrollTo(0, to), 30);
        }, readUrl());
    });
    if (HASH && !fixedUrl) addEventListener('hashchange', () => (url.value = readUrl()));
    document.addEventListener('click', (event) => {
        const link = (event.target as Element).closest?.('a[href]') as HTMLAnchorElement | null;
        if (!link || event.defaultPrevented || event.button || event.metaKey || event.ctrlKey || event.shiftKey || link.target || link.hasAttribute('download')) return;
        const target = link.getAttribute('href')!;
        const inside = HASH ? target.startsWith('#/') : target.startsWith('/') && !target.startsWith('/kelola') && !/\.\w+$/.test(target);
        if (!inside) return;
        event.preventDefault();
        go(HASH ? target.slice(1) : target);
    });
}

/** Mencocokkan pola seperti "/pesanan/:token". */
export function match(pattern: string, value: string): Record<string, string> | null {
    const a = pattern.split('/');
    const b = value.split('/');
    if (a.length !== b.length) return null;
    const params: Record<string, string> = {};
    for (let i = 0; i < a.length; i++) {
        if (a[i].startsWith(':')) params[a[i].slice(1)] = decodeURIComponent(b[i]);
        else if (a[i] !== b[i]) return null;
    }

    return params;
}
