import { flushSync } from 'react-dom';
import { createRoot } from 'react-dom/client';
import { setApi, type Api } from './api';
import { App } from './app';
import { inPhoneFrame } from './lib/mode';
import { watchNetwork } from './lib/network';
import { unlockSound } from './lib/sound';
import { startRouter } from './router';
import { keepFresh, loadCatalog } from './state/catalog';
import { loadMember } from './state/member';
import { loadOrders, orders, watchOrders } from './state/orders';

/** Menyalakan aplikasi dengan sumber data yang diberikan. */
export async function start(api: Api) {
    setApi(api);
    document.documentElement.classList.toggle('di-ponsel', inPhoneFrame);
    startRouter();
    unlockSound();
    watchNetwork();
    await loadCatalog();
    const root = document.getElementById('app')!;
    root.replaceChildren();
    flushSync(() => createRoot(root).render(<App />));
    document.documentElement.classList.add('siap');
    if (orders.value.length) {
        loadOrders();
        loadMember();
    }
    keepFresh();
    watchOrders();
}
