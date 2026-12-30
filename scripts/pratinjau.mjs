/*
 * Menyatukan hasil "vite build --config vite.pratinjau.config.js" dengan katalog dari database menjadi satu berkas HTML
 * yang bisa dibuka tanpa server dan tanpa internet. Jalankan: npm run pratinjau
 *
 * Kalau berkasnya akan ditaruh di website, sebut alamatnya: npm run pratinjau -- https://contoh.id/hoho/
 * WhatsApp hanya menampilkan gambar di kartu tautan kalau alamat gambarnya lengkap.
 */
import { execFileSync } from 'node:child_process';
import { copyFileSync, readFileSync, rmSync, statSync, writeFileSync } from 'node:fs';

const root = new URL('..', import.meta.url).pathname;
const folder = `${root}storage/pratinjau/`;
const read = (path) => readFileSync(path, 'utf8').trim();

const catalog = execFileSync('php', ['artisan', 'toko:katalog'], { cwd: root, encoding: 'utf8' });
JSON.parse(catalog);
const mark = read(`${root}public/favicon.svg`);
// Tulisan "</script" di dalam skrip akan menutup elemennya sebelum waktunya.
const script = read(`${folder}app.js`).replaceAll('</script', '<\\/script').replaceAll('<!--', '<\\!--');
const style = read(`${folder}app.css`);

// Satu ukuran untuk setiap gambar, supaya berkasnya tetap ringan dikirim lewat WhatsApp.
const largest = (name) => (/^(gerai|suasana|lampu-dinding).*(?<!tegak)$/.test(name) ? 1600 : /^(gerai|suasana)/.test(name) ? 1000 : 700);
// Yang dilihat lebih dulu ditaruh lebih depan: gerai di ponsel, gerai di layar lebar, gelas di halaman depan, dan seterusnya.
const ORDER = [/^gerai.*tegak$/, /^gerai/, /^(aren-latte|matcha-milk|berry-lemonade|flotho|pandan-latte|cendol-dawet|americano)-es2$/, /^(suasana|lampu)/, /-es2$/, /^kosong/, /^(?!.*-es[01]$)/, /./];
const turn = (name) => ORDER.findIndex((pattern) => pattern.test(name));
const images = Object.entries(JSON.parse(read(`${root}resources/app/art/gambar.json`))).sort(([a], [b]) => turn(a) - turn(b)).map(([name, widths]) => {
    const width = widths.filter((w) => w <= largest(name)).at(-1) ?? widths[0];

    return `<script data-gambar>gambar('${name}','${readFileSync(`${root}public/gambar/3d/${name}-${width}.webp`).toString('base64')}')</script>`;
});

const address = process.argv[2] && new URL(process.argv[2].replace(/\/?$/, '/')).href;
const card = address ? `<meta property="og:type" content="website">
<meta property="og:locale" content="id_ID">
<meta property="og:url" content="${address}">
<meta property="og:title" content="Contoh website HOHO Coffee">
<meta property="og:description" content="Halaman depan dan web pesan. Prototipe oleh Revano Maliq, bukan situs resmi.">
<meta property="og:image" content="${address}bagikan.jpg">
<meta property="og:image:width" content="1200"><meta property="og:image:height" content="630">
<meta name="twitter:card" content="summary_large_image">
` : '';

const html = `<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>HOHO Coffee (prototipe)</title>
<meta name="description" content="Contoh halaman depan dan web pesan untuk HOHO Coffee Surabaya. Prototipe, bukan situs resmi, dan pesanannya tidak sampai ke gerai.">
${card}<meta name="robots" content="noindex, nofollow">
<meta name="theme-color" content="#788c6d">
<meta name="format-detection" content="telephone=no">
<link rel="icon" href="data:image/svg+xml,${encodeURIComponent(mark)}">
<style>${style}
/* Lampiran di iPhone tampil tanpa menjalankan skrip, jadi pembukanya memberi tahu jalan lain. Kalau skripnya jalan, tulisan ini tidak sempat muncul. */
.pembuka { animation: none; }
.pembuka p { position: absolute; inset: auto 32px 72px; max-width: 420px; margin: auto; text-align: center; animation: terang .5s 5s both; }</style>
</head>
<body>
<div id="app"><div class="pembuka"><span class="merek" aria-hidden="true">HOHO <span>COFFEE</span></span><p>Belum terbuka juga? Pratinjau ini tidak bisa jalan dari lampiran di iPhone. Buka lewat alamat websitenya, atau buka berkasnya di laptop dengan Chrome.</p></div></div>
<script type="application/json" id="awal">${catalog}</script>
<script>${script}</script>
${images.join('\n')}
</body>
</html>
`;

writeFileSync(`${folder}index.html`, html);
for (const file of ['app.js', 'app.css']) rmSync(`${folder}${file}`);
if (address) copyFileSync(`${root}public/gambar/bagikan-prototipe.jpg`, `${folder}bagikan.jpg`);
console.log(`storage/pratinjau/index.html, ${Math.round(statSync(`${folder}index.html`).size / 1024)} KB`);
