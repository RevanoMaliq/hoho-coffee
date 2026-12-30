import { useSignals } from '@preact/signals-react/runtime';
import { type CSSProperties, useEffect, useMemo, useRef, useState } from 'react';
import { Icon } from '../art/Icon';
import { imageFor } from '../art/images';
import { Lamps } from '../art/Lamps';
import { Picture } from '../art/Picture';
import { ShopView } from '../art/Shop';
import { blend } from '../lib/day';
import { kapital, rupiah, terbilang } from '../lib/format';
import { openState } from '../lib/hours';
import { resolveOptions, unitPrice } from '../lib/pricing';
import { local, minutesText } from '../lib/time';
import { calm, useSeen } from '../lib/view';
import { Art, ProductArt } from '../parts/Art';
import { Footer } from '../parts/chrome';
import { StoreLine } from '../parts/StorePicker';
import { go, href } from '../router';
import { catalog, groupsOf, now, productBySlug, storeBySlug } from '../state/catalog';
import { chooseStore } from '../state/session';
import type { Product } from '../types';
import { Choices } from '../ui/controls';

/* Penggaris harinya mulai pukul 06.00 sampai 06.00 esoknya, supaya malamnya utuh di sebelah kanan. */
const FROM = 360;
const TO = FROM + 1440;
const share = (minutes: number) => ((minutes - FROM) / (TO - FROM)) * 100;

/** Gerai Tunjungan dengan cahaya yang mengikuti jam. Pengunjung bisa menggesernya. */
function Front() {
    useSignals();
    const shop = storeBySlug('tunjungan') ?? catalog.value.stores[0];
    const today = local(now.value);
    const state = openState(shop, now.value);
    const [opens, closes] = shop.week[today.weekday] ?? [600, 1440];
    const current = today.minutes < FROM ? today.minutes + 1440 : today.minutes;
    const [at, setAt] = useState<number | null>(null);
    const [touched, setTouched] = useState(false);
    const [playing, setPlaying] = useState(false);
    // Saat tutup, yang diperlihatkan suasana setelah buka lagi. Pintu tertutup hanya terlihat kalau jamnya digeser.
    const shown = at ?? (state.open ? current : opens + 30);
    const openThen = shown >= opens && shown < closes;

    useEffect(() => {
        if (!playing) return;
        const begin = performance.now();
        const from = opens - 75;
        const to = Math.min(TO, closes + 75);
        let frame = requestAnimationFrame(function step(time) {
            const t = Math.min(1, (time - begin) / 9000);
            setAt(Math.round(from + (to - from) * t));
            if (t < 1) frame = requestAnimationFrame(step);
            else {
                setPlaying(false);
                setAt(null);
            }
        });

        return () => cancelAnimationFrame(frame);
    }, [playing]);

    // Yang tebal jam gambarnya. Saat tutup, jam bukanya yang lebih berguna daripada jam sekarang.
    const waiting = at === null && !state.open && state.short.startsWith('Buka');
    const text = at !== null ? (openThen ? 'Buka' : 'Tutup') : waiting ? 'Sekarang tutup' : state.text;

    return (
        <section className="muka" aria-label="HOHO Coffee">
            <div className="muka-gambar">
                <ShopView layers={blend(shown, opens, closes)} all={touched} eager title={`Gambar tiga dimensi gerai Tunjungan pukul ${minutesText(shown)}`} />
                <div className="muka-jam">
                    <p><b>{waiting ? state.short : minutesText(at === null ? current : shown)}</b><span className={at === null ? state.tone : openThen ? 'buka' : 'tutup'}>{text}</span></p>
                    <button type="button" className="tombol-putar" onClick={() => { setTouched(true); setPlaying(!playing && at === null); setAt(null); }}><Icon name={playing ? 'jeda' : at !== null ? 'ulang' : 'putar'} size={18} className={playing || at === null ? 'padat' : undefined} />{playing ? 'Berhenti' : at !== null ? 'Ke jam sekarang' : 'Putar satu hari'}</button>
                    <div className="penggaris" style={{ '--di': `${share(shown)}%`, '--buka': `${share(opens)}%`, '--tutup': `${share(Math.min(closes, TO))}%` } as CSSProperties}>
                        <input type="range" min={FROM} max={TO} step={5} value={shown} aria-label="Lihat gerai Tunjungan pada jam lain" aria-valuetext={`Pukul ${minutesText(shown)}, ${openThen ? 'buka' : 'tutup'}`}
                            onPointerEnter={() => setTouched(true)} onPointerDown={() => { setTouched(true); setPlaying(false); }} onFocus={() => setTouched(true)}
                            onChange={(e) => { setTouched(true); setPlaying(false); setAt(Number(e.currentTarget.value)); }} />
                        <span className="penggaris-garis" aria-hidden="true" />
                        <span className="penggaris-angka" aria-hidden="true">{Array.from({ length: 9 }, (_, i) => <i key={i} style={{ left: `${(i / 8) * 100}%` }}>{minutesText(FROM + i * 180).slice(0, 2)}</i>)}</span>
                    </div>
                </div>
            </div>
            <div className="muka-teks">
                <h1><b>HO</b>me away <span>from <b>HO</b>me</span></h1>
                <div>
                    <p>Kopi, matcha, dan camilan di {terbilang(catalog.value.stores.length)} gerai di Surabaya. Pesan dari ponsel, lalu ambil tanpa antre, minum di meja, atau minta diantar.</p>
                    <div className="berjajar"><a className="tombol tombol-utama tombol-besar" href={href('/pesan')}>Pesan sekarang</a><a className="tombol tombol-tipis tombol-besar" href={href('/menu')}>Lihat menu</a></div>
                </div>
            </div>
        </section>
    );
}

/** Kalimatnya mengikuti jumlah gerai dan jam bukanya di panel. */
function Statement() {
    useSignals();
    const { stores } = catalog.value;
    const late = stores.filter((s) => s.week.some((day) => day && day[1] >= 1440)).length;
    const who = late === stores.length ? (late > 1 ? 'semuanya ' : '') : `${terbilang(late)} di antaranya `;

    return <p className="pernyataan">{kapital(terbilang(stores.length))} gerai di Surabaya{late > 0 && `, ${who}buka sampai tengah malam`}.</p>;
}

const STAGE = ['aren-latte', 'matcha-milk', 'berry-lemonade', 'flotho', 'pandan-latte', 'cendol-dawet', 'americano'];

/** Pilihan yang berbeda dari biasanya, ditulis di alamat supaya lembar raciknya langsung sesuai. */
export const presetPath = (product: Product, options: { id: number; default: boolean }[]) => {
    const ids = options.filter((o) => !o.default).map((o) => o.id);

    return `/menu/${product.slug}${ids.length ? `?pilih=${ids.join('.')}` : ''}`;
};

function Stage() {
    useSignals();
    const products = STAGE.flatMap((slug) => productBySlug.value.get(slug) ?? []);
    const [slug, setSlug] = useState(products[0]?.slug);
    const [options, setOptions] = useState<number[]>([]);
    const product = products.find((p) => p.slug === slug);
    const chosen = useMemo(() => (product ? resolveOptions(catalog.value, product, options) : []), [product, options, catalog.value]);
    if (!product) return null;
    const effects = chosen.flatMap((o) => o.effect ?? []);
    // Hanya pilihan yang mengubah gambarnya. Yang lain tetap ada di lembar racik.
    const answers = (p: Product, effect: string) => !p.photo && imageFor(p.art, p.kind, [effect]) !== imageFor(p.art, p.kind);
    const groups = groupsOf(product).filter((g) => (g.slug === 'suhu' ? answers(product, 'panas') : g.slug === 'es' && answers(product, 'es-sedikit') && !effects.includes('panas')));

    return (
        <section className="panggung" aria-labelledby="panggung">
            <header><h2 id="panggung">Pilih, racik, lihat hasilnya</h2><p>{products.some((p) => answers(p, 'es-sedikit')) ? 'Panas atau dingin, esnya banyak atau tidak, semuanya terlihat sebelum dipesan.' : 'Pilih minumannya, lalu racik sesukamu.'}</p></header>
            <div className="panggung-nama" role="group" aria-label="Contoh menu">
                {products.map((p) => <button key={p.slug} type="button" aria-pressed={p.slug === slug} onClick={() => setSlug(p.slug)} onMouseEnter={() => matchMedia('(min-width: 1000px) and (hover: hover)').matches && setSlug(p.slug)}>{p.name}</button>)}
            </div>
            <div className="panggung-gelas"><ProductArt product={product} effects={effects} title={`${product.name}${effects.includes('panas') ? ' panas' : ''}`} sizes="(min-width: 1000px) 660px, 80vw" /></div>
            <div className="panggung-racik">
                <p className="panggung-isi"><strong>{product.name}</strong>{product.description}</p>
                {groups.map((g) => {
                    const ids = g.options.map((o) => o.id);

                    return <Choices key={g.slug} name={g.slug} legend={g.name} value={chosen.find((o) => ids.includes(o.id))?.id ?? null} onChange={(id) => setOptions([...options.filter((x) => !ids.includes(x)), id])}
                        options={g.options.map((o) => ({ value: o.id, label: g.slug === 'es' && !/es/i.test(o.name) ? `Es ${o.name.toLowerCase()}` : o.name }))} />;
                })}
                <a className="tombol tombol-utama tombol-besar" href={href(presetPath(product, chosen))}><span>Pesan ini</span><b>{rupiah(unitPrice(product, chosen))}</b></a>
            </div>
        </section>
    );
}

/* Hanya yang dicentang di panel (fitur gerai) yang disebut. */
const PLACE: [needs: string[], name: string, text: string][] = [
    [['lantai-dua', 'outdoor'], 'Dua lantai', 'ditambah area luar'], [['komik'], 'Komik dan novel', 'untuk dibaca di tempat'],
    [['permainan'], 'Permainan meja', 'untuk datang beramai-ramai'], [['colokan', 'wifi'], 'Colokan dan Wi-Fi', 'untuk yang membawa pekerjaan'],
];

function Atmosphere() {
    useSignals();
    const shop = storeBySlug('tunjungan') ?? catalog.value.stores[0];
    const place = PLACE.filter(([needs]) => needs.every((n) => shop.features.includes(n)));

    return (
        <section className="suasana" id="suasana" aria-labelledby="judul-suasana">
            <Picture name="suasana" className="suasana-gambar" alt="Gambar tiga dimensi meja kafe malam hari dengan kopi, komik, dan permainan balok" />
            <div className="suasana-teks">
                <h2 id="judul-suasana">Betah sampai malam</h2>
                {place.length > 0 && <div><h3>Di gerai {shop.name}</h3><dl>{place.map(([, name, text]) => <div key={name}><dt>{name}</dt><dd>{text}</dd></div>)}</dl></div>}
            </div>
            {shop.rating && <p className="suasana-nilai"><Icon name="bintang" size={20} /><span><b>{shop.rating.value.toLocaleString('id-ID', { minimumFractionDigits: 1 })}</b> di Google untuk gerai {shop.name}, dari {shop.rating.count.toLocaleString('id-ID')} ulasan. <small>{kapital(shop.rating.source.replace(/^Google, /, ''))}.</small></span></p>}
        </section>
    );
}

/** Camilan berjajar tanpa kotak, seperti di atas meja. Di ponsel digeser, di layar lebar dua baris. */
function Snacks() {
    useSignals();
    const snacks = catalog.value.products.filter((p) => p.kind === 'makanan').slice(0, 7);
    if (snacks.length < 3) return null;

    return (
        <section className="camilan-depan" aria-labelledby="judul-camilan">
            <h2 id="judul-camilan">Teman minumnya</h2>
            <ul>
                {snacks.map((p) => <li key={p.id}><a href={href(`/menu/${p.slug}`)}><ProductArt product={p} sizes="(min-width: 1000px) 380px, 66vw" /><strong>{p.name}</strong><span>{rupiah(p.price)}{p.priceSource === 'perkiraan' && <small> perkiraan</small>}</span></a></li>)}
                <li className="camilan-semua"><a href={href('/menu?bagian=camilan')}>Semua camilan<Icon name="kanan" size={28} /></a></li>
            </ul>
        </section>
    );
}

const WAYS = [
    { name: 'Ambil', text: 'Pesan dari mana saja. Namamu dipanggil saat minumannya jadi.' },
    { name: 'Di meja', text: 'Pindai kode di meja, pesan dari kursi, minumannya diantar.' },
    { name: 'Antar', text: 'Ongkirnya langsung terlihat, dihitung dari gerai terdekat.' },
];
const PROGRESS = [{ name: 'Masuk antrean', level: 0.12 }, { name: 'Sedang diracik', level: 0.72 }, { name: 'Siap diambil', level: 1 }];

/** Contoh pesanan yang berjalan sendiri: gelasnya terisi mengikuti statusnya. */
function Progress() {
    useSignals();
    const box = useRef<HTMLDivElement>(null);
    const seen = useSeen(box, 0.5);
    const [step, setStep] = useState(0);
    const [run, setRun] = useState(0);
    useEffect(() => {
        if (!seen) return;
        setStep(0);
        const timers = [setTimeout(() => setStep(1), calm() ? 0 : 1500), setTimeout(() => setStep(2), calm() ? 0 : 5200)];

        return () => timers.forEach(clearTimeout);
    }, [seen, run]);
    const drink = productBySlug.value.get('matcha-milk') ?? catalog.value.products[0];

    return (
        <div className={`jalannya langkah-${step}`} ref={box}>
            <Art art={drink.art} kind={drink.kind} level={PROGRESS[step].level} name="Sari" sizes="(min-width: 1000px) 340px, 55vw" />
            <div>
                <p className="jalannya-nomor">T-024</p>
                <p className="jalannya-status" key={step}>{PROGRESS[step].name}</p>
                <ol aria-hidden="true">{PROGRESS.map((p, i) => <li key={p.name} className={i <= step ? 'lewat' : ''} />)}</ol>
                <p className="jalannya-isi"><b>{drink.name}, untuk Sari</b><span>Ambil di Tunjungan</span></p>
                <button type="button" className="tombol tombol-teks" onClick={() => setRun(run + 1)} disabled={step < 2}>Putar lagi</button>
            </div>
        </div>
    );
}

function Ways() {
    return (
        <section className="cara-pesan" id="cara-pesan" aria-labelledby="judul-cara">
            <div className="cara-pesan-teks">
                <h2 id="judul-cara">Pesan tanpa antre</h2>
                <ul>{WAYS.map((w) => <li key={w.name}><h3>{w.name}</h3><p>{w.text}</p></li>)}</ul>
            </div>
            <Progress />
        </section>
    );
}

function LampCard() {
    useSignals();
    const size = catalog.value.settings.card_windows;
    const box = useRef<HTMLElement>(null);
    const seen = useSeen(box, 0.45);
    const [lit, setLit] = useState(0);
    useEffect(() => {
        if (!seen || lit >= size) return;
        const timer = setTimeout(() => setLit(calm() ? size : lit + 1), lit ? 330 : 500);

        return () => clearTimeout(timer);
    }, [seen, lit, size]);

    return (
        <section className="kartu-lampu" ref={box} aria-labelledby="judul-kartu">
            <Lamps lit={lit} total={size} />
            <div>
                <h2 id="judul-kartu">Satu minuman, satu lampu</h2>
                <p>{kapital(terbilang(size))} lampu menyala, minuman berikutnya gratis. Kartunya tersimpan di ponsel, tanpa mendaftar.</p>
                <a className="tombol tombol-putih" href={href('/kartu')}>Lihat kartu</a>
            </div>
        </section>
    );
}

const FRIENDS: [string, string][] = [['aren-latte', 'Dimas'], ['berry-lemonade', 'Sari'], ['matcha-milk', 'Bagas'], ['strawberry-tea', 'Ayu']];

function Together() {
    useSignals();

    return (
        <section className="bareng-depan" aria-labelledby="judul-bareng">
            <div className="bareng-gelas" aria-hidden="true">
                {FRIENDS.map(([slug, name]) => {
                    const p = productBySlug.value.get(slug);

                    return p && <ProductArt key={slug} product={p} name={name} sizes="(min-width: 1000px) 190px, 24vw" />;
                })}
            </div>
            <div>
                <h2 id="judul-bareng">Titip kopi sekantor</h2>
                <p>Kirim satu tautan ke grup. Semua memilih dari ponselnya, tagihannya terbagi per orang.</p>
                <a className="tombol tombol-gelap" href={href('/bareng')}>Mulai pesan bareng</a>
            </div>
        </section>
    );
}

function Shops() {
    useSignals();

    return (
        <section className="gerai-depan" id="gerai" aria-labelledby="judul-gerai">
            <h2 id="judul-gerai">{kapital(terbilang(catalog.value.stores.length))} gerai di Surabaya</h2>
            <ul>
                {catalog.value.stores.map((s) => (
                    <li key={s.slug}>
                        <h3><a href={href(`/gerai/${s.slug}`)}>{s.name}</a></h3>
                        <div><p>{s.address}</p><StoreLine target={s} /></div>
                        <div className="gerai-depan-aksi">
                            {s.phone && <a href={`https://wa.me/${s.phone}`} target="_blank" rel="noopener">WhatsApp</a>}
                            {s.mapsUrl && <a href={s.mapsUrl} target="_blank" rel="noopener">Petunjuk jalan</a>}
                            <button type="button" className="tombol tombol-tipis" onClick={() => { chooseStore(s.slug); go('/pesan'); }}>Pesan dari sini</button>
                        </div>
                    </li>
                ))}
            </ul>
        </section>
    );
}

/** Halaman depan: memperkenalkan kedainya, lalu mengantar ke pemesanan. */
export function Landing() {
    useSignals();

    return (
        <main className="depan-isi">
            <Front />
            <Statement />
            <Stage />
            <Atmosphere />
            <Snacks />
            <Ways />
            <LampCard />
            <Together />
            <Shops />
            <Footer big />
        </main>
    );
}
