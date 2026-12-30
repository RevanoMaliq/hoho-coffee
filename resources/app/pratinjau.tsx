import './styles/app.css';
import { answerFrames, parentApi } from './api/frame';
import { mockApi } from './api/mock';
import { setImageSource } from './art/images';
import { inPhoneFrame } from './lib/mode';
import { start } from './start';

/*
 * Pintu masuk pratinjau satu berkas, dibuat oleh scripts/pratinjau.mjs. Gambarnya ditaruh di belakang skrip ini dan
 * datang satu per satu, jadi halamannya sudah bisa dipakai sebelum seluruh berkasnya selesai diunduh.
 */
const BLANK = 'data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7#';
const arrived = new Map<string, string>();
setImageSource((name) => arrived.get(name) ?? BLANK + name);
Object.assign(window, {
    gambar(name: string, data: string) {
        const url = `data:image/webp;base64,${data}`;
        arrived.set(name, url);
        for (const attribute of ['src', 'srcset']) {
            document.querySelectorAll(`[${attribute}="${BLANK}${name}"]`).forEach((waiting) => waiting.setAttribute(attribute, url));
        }
    },
});
if (!inPhoneFrame) answerFrames(mockApi);
start(inPhoneFrame ? parentApi() : mockApi);
