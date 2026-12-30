import { ApiError, type Api } from './index';

/*
 * Di halaman dua layar pratinjau, ponselnya berjalan di dalam bingkai. Permintaannya diteruskan ke halaman yang memuatnya,
 * supaya pembeli dan barista memakai data yang sama walau peramban tidak membagikan penyimpanan ke bingkai.
 */
type Ask = { hoho: 'minta'; id: number; name: keyof Api; args: unknown[] };
type Reply = { hoho: 'balas'; id: number; value?: unknown; error?: { message: string; status: number } };

const target = location.protocol.startsWith('http') ? location.origin : '*';

/** Dipakai di dalam bingkai. */
export function parentApi(): Api {
    const waiting = new Map<number, { resolve: (value: never) => void; reject: (error: Error) => void }>();
    let last = 0;
    addEventListener('message', ({ source, data }: MessageEvent<Reply>) => {
        const call = source === parent && data?.hoho === 'balas' ? waiting.get(data.id) : undefined;
        if (!call) return;
        waiting.delete(data.id);
        if (data.error) call.reject(new ApiError(data.error.message, data.error.status));
        else call.resolve(data.value as never);
    });

    return new Proxy({} as Api, {
        get: (_, name) => (...args: unknown[]) => new Promise((resolve, reject) => {
            waiting.set(++last, { resolve, reject });
            parent.postMessage({ hoho: 'minta', id: last, name, args } as Ask, target);
        }),
    });
}

/** Dipakai di halaman yang memuat bingkainya. Hanya menjawab bingkai milik halaman ini sendiri. */
export function answerFrames(api: Api) {
    addEventListener('message', async ({ source, data }: MessageEvent<Ask>) => {
        if (data?.hoho !== 'minta' || !Object.hasOwn(api, data.name)) return;
        const frame = [...document.querySelectorAll('iframe')].find((f) => f.contentWindow === source)?.contentWindow;
        if (!frame) return;
        const reply: Reply = { hoho: 'balas', id: data.id };
        try {
            reply.value = await (api[data.name] as (...args: unknown[]) => Promise<unknown>)(...data.args);
        } catch (error) {
            reply.error = { message: (error as Error).message, status: error instanceof ApiError ? error.status : 0 };
        }
        frame.postMessage(reply, target);
    });
}
