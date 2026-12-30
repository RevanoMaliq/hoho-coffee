import { useEffect, useState } from 'react';
import { createRoot } from 'react-dom/client';
import { rupiah } from '../app/lib/format';
import { ART } from '../app/art/images';
import { Art } from '../app/parts/Art';
import { TasteMeter } from '../app/parts/TasteMeter';
import type { Taste } from '../app/types';
import { angkaDari, kabari, pilih } from './bantu';

type Isi = { name: string; price: number; description: string; kind: 'minuman' | 'makanan'; art: string | null; photo: string | null; taste: Taste };

function baca(form: HTMLFormElement, photo: string | null): Isi {
    const data = new FormData(form);
    const text = (key: string) => String(data.get(key) ?? '').trim();
    const taste = (key: string) => Number(data.get(`rasa[${key}]`) ?? 0);

    return {
        name: text('nama') || 'Nama menu', price: angkaDari(text('harga')), description: text('keterangan'), kind: text('macam') === 'makanan' ? 'makanan' : 'minuman',
        art: text('ilustrasi') || null, photo: data.get('hapus_foto') ? null : photo, taste: { kopi: taste('kopi'), manis: taste('manis'), susu: taste('susu'), segar: taste('segar') },
    };
}

/** Yang akan dilihat pembeli, berubah sambil diketik. */
function Contoh({ form, first }: { form: HTMLFormElement; first: string | null }) {
    const [photo, setPhoto] = useState(first);
    const [isi, setIsi] = useState(() => baca(form, first));
    useEffect(() => {
        const update = () => setIsi(baca(form, photo));
        const change = async (event: Event) => {
            const input = event.target as HTMLInputElement;
            if (input.type === 'file' && input.files?.[0]) setPhoto(await kecilkan(input));
            update();
        };
        update();
        form.addEventListener('input', update);
        form.addEventListener('change', change);

        return () => {
            form.removeEventListener('input', update);
            form.removeEventListener('change', change);
        };
    }, [photo]);

    return (
        <>
            <span className="bingkai"><Art art={isi.art} kind={isi.kind} photo={isi.photo} sizes="220px" /></span>
            <strong>{isi.name}</strong>
            {isi.description && <p>{isi.description}</p>}
            <b>{rupiah(isi.price)}</b>
            {isi.kind === 'minuman' && <TasteMeter taste={isi.taste} />}
        </>
    );
}

/** Foto dari ponsel bisa 5 MB lebih. Dikecilkan dulu supaya cepat dikirim dan ringan di website. */
async function kecilkan(input: HTMLInputElement): Promise<string | null> {
    const file = input.files![0];
    try {
        const image = await createImageBitmap(file, { imageOrientation: 'from-image' });
        const scale = Math.min(1, 1000 / Math.max(image.width, image.height));
        const canvas = document.createElement('canvas');
        canvas.width = Math.round(image.width * scale);
        canvas.height = Math.round(image.height * scale);
        canvas.getContext('2d')!.drawImage(image, 0, 0, canvas.width, canvas.height);
        const blob = await new Promise<Blob | null>((done) => canvas.toBlob(done, 'image/webp', 0.84));
        if (blob && (scale < 1 || blob.size < file.size)) {
            const files = new DataTransfer();
            files.items.add(new File([blob], `${file.name.replace(/\.\w+$/, '')}.${blob.type === 'image/webp' ? 'webp' : 'png'}`, { type: blob.type }));
            input.files = files.files;
        }

        return URL.createObjectURL(input.files![0]);
    } catch {
        input.value = '';
        kabari('Gambar itu tidak bisa dibaca. Pakai foto JPG, PNG, atau WebP.');

        return null;
    }
}

/** Pilihan ilustrasi, disaring menurut jenis menunya. */
function pasangIlustrasi(form: HTMLFormElement) {
    const box = pilih('[data-pilih-gambar]', form)!;
    const chosen = pilih<HTMLInputElement>('input[name="ilustrasi"]', box)!.value;
    const labels = ART.map(({ name, kind }) => {
        const label = document.createElement('label');
        label.dataset.jenis = kind;
        label.innerHTML = '<input type="radio" name="ilustrasi"><gambar-menu></gambar-menu>';
        const [input, art] = label.children as unknown as [HTMLInputElement, HTMLElement];
        input.value = name;
        input.defaultChecked = name === chosen;
        input.setAttribute('aria-label', name.replaceAll('-', ' '));
        art.setAttribute('jenis', kind);
        art.setAttribute('art', name);

        return label;
    });
    box.replaceChildren(...labels);
    const filter = () => {
        const kind = pilih<HTMLInputElement>('input[name="macam"]:checked', form)?.value ?? 'minuman';
        labels.forEach((label) => (label.hidden = label.dataset.jenis !== kind));
        const now = labels.find((label) => label.querySelector('input')!.checked);
        if (!now || now.hidden) labels.find((label) => !label.hidden)!.querySelector('input')!.checked = true;
    };
    form.addEventListener('change', (event) => (event.target as HTMLInputElement).name === 'macam' && filter());
    filter();
    const now = labels.find((label) => label.querySelector('input')!.checked);
    if (now) box.scrollTop = now.offsetTop - box.offsetTop - 60;
}

export function pasangFormulirMenu() {
    const node = pilih('[data-contoh-menu]');
    const form = pilih<HTMLFormElement>('form[data-formulir-menu]');
    if (form) pasangIlustrasi(form);
    if (node && form) createRoot(node).render(<Contoh form={form} first={node.dataset.foto || null} />);
    form?.addEventListener('input', (event) => {
        const range = event.target as HTMLInputElement;
        if (range.type === 'range') range.nextElementSibling!.textContent = range.value;
    });
}
