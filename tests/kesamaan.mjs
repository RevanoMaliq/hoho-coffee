/*
 * Mengerjakan soal di tests/fixtures/hitung.json dengan kode yang dipakai di ponsel, lalu mencocokkannya
 * dengan jawaban server. Soalnya dibuat oleh tests/Feature/KesamaanTest.php. Jalankan: npm run uji
 */
import assert from 'node:assert/strict';
import { readFile } from 'node:fs/promises';
import { createServer } from 'vite';

const root = new URL('..', import.meta.url).pathname;
const vite = await createServer({ root, configFile: false, logLevel: 'error', appType: 'custom', server: { middlewareMode: true, hmr: false, ws: false, watch: null }, optimizeDeps: { noDiscovery: true, include: [] } });
let failed = 0;

const check = (name, work) => {
    try {
        work();
    } catch (error) {
        failed++;
        if (failed <= 5) console.error(`GAGAL ${name}\n${error.message}\n`);
    }
};

try {
    const [{ quote }, { openState, slots }, { startOfDay }] = await Promise.all(['pricing', 'hours', 'time'].map((name) => vite.ssrLoadModule(`/resources/app/lib/${name}.ts`)));
    const { katalog, hitungan, jam } = JSON.parse(await readFile(new URL('fixtures/hitung.json', import.meta.url), 'utf8'));
    const store = (slug) => katalog.stores.find((s) => s.slug === slug);

    hitungan.forEach(({ soal, jawab }, i) => check(`hitungan ${i} ${JSON.stringify(soal)}`, () => {
        const q = quote(katalog, {
            ...soal, store: store(soal.store), voucher: katalog.vouchers.find((v) => v.code === soal.voucher) ?? null, at: Date.parse(soal.at),
            place: { area: soal.area, lat: null, lng: null },
        });
        assert.deepEqual(q.problems, jawab.problems);
        // Menu yang habis dibuang server dari hitungan, sedangkan di ponsel tetap tampil sampai pembeli menghapusnya.
        if (jawab.problems.some((p) => p.includes('habis'))) return;
        assert.deepEqual(
            { subtotal: q.subtotal, rewardDiscount: q.rewardDiscount, voucherDiscount: q.voucherDiscount, deliveryFee: q.deliveryFee, total: q.total, distance: q.distance, voucherProblem: q.voucherProblem, drinks: q.drinks, items: q.itemCount, wait: q.wait },
            { subtotal: jawab.subtotal, rewardDiscount: jawab.rewardDiscount, voucherDiscount: jawab.voucherDiscount, deliveryFee: jawab.deliveryFee, total: jawab.total, distance: jawab.distance, voucherProblem: jawab.voucherProblem, drinks: jawab.drinks, items: jawab.items, wait: jawab.wait },
        );
    }));

    jam.forEach(({ gerai, sekarang, buka, tulisan, pilihan }, i) => check(`jam ${i} ${gerai} ${sekarang}`, () => {
        const now = Date.parse(sekarang);
        const state = openState(store(gerai), now);
        assert.equal(state.open, buka);
        assert.equal(buka ? state.short : state.text, tulisan);

        // Semua waktu yang ditawarkan ponsel harus diterima server. Sebaliknya boleh kurang satu, karena ponsel memberi jeda lebih panjang.
        const offered = slots(store(gerai), katalog.settings, now).flatMap((d) => d.times);
        const accepted = pilihan.map((minute) => startOfDay(now) + minute * 60_000);
        assert.deepEqual(offered.filter((t) => !accepted.includes(t)), []);
        assert.ok(accepted.length - offered.length <= 1, `server menerima ${accepted.length} waktu, ponsel menawarkan ${offered.length}`);
    }));

    console.log(failed ? `${failed} dari ${hitungan.length + jam.length} soal berbeda.` : `${hitungan.length} hitungan dan ${jam.length} jam buka sama dengan server.`);
} finally {
    await vite.close();
}
process.exit(failed ? 1 : 0);
