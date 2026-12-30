import { pilih, semua } from './bantu';

/** Angka tepat muncul saat batang atau kotak ditunjuk, disentuh, atau dipilih dengan tombol panah. */
export function pasangGrafik() {
    semua('[data-grafik]').forEach((chart) => {
        const tip = document.createElement('div');
        tip.className = 'petunjuk-angka';
        tip.hidden = true;
        const value = document.createElement('b');
        const label = document.createElement('span');
        tip.append(value, label);
        chart.append(tip);

        const marks = semua('[data-nilai]', chart);
        let at = -1;
        const clear = () => {
            marks[at]?.removeAttribute('data-tunjuk');
            tip.hidden = true;
            at = -1;
        };
        const show = (index: number) => {
            if (index === at) return;
            clear();
            const mark = marks[(at = index)];
            mark.setAttribute('data-tunjuk', '');
            value.textContent = mark.dataset.nilai!;
            label.textContent = mark.dataset.nama!;
            tip.hidden = false;
            const box = chart.getBoundingClientRect();
            const spot = mark.getBoundingClientRect();
            const bar = mark.querySelector('i')?.getBoundingClientRect() ?? spot;
            const left = spot.left + spot.width / 2 - box.left - tip.offsetWidth / 2;
            tip.style.left = `${Math.max(0, Math.min(box.width - tip.offsetWidth, left))}px`;
            tip.style.top = `${Math.max(-6, bar.top - box.top - tip.offsetHeight - 8)}px`;
        };

        chart.addEventListener('pointermove', (event) => {
            const mark = (event.target as Element).closest<HTMLElement>('[data-nilai]');
            if (mark) show(marks.indexOf(mark));
        });
        chart.addEventListener('pointerdown', (event) => {
            const mark = (event.target as Element).closest<HTMLElement>('[data-nilai]');
            if (mark) show(marks.indexOf(mark));
        });
        chart.addEventListener('pointerleave', (event) => event.pointerType === 'mouse' && clear());
        chart.addEventListener('blur', clear, true);
        chart.addEventListener('keydown', (event) => {
            const row = Number(chart.dataset.baris ?? 0);
            const step = { ArrowRight: 1, ArrowLeft: -1, ArrowDown: row, ArrowUp: -row }[event.key];
            if (event.key === 'Escape') clear();
            if (!step) return;
            event.preventDefault();
            show(Math.max(0, Math.min(marks.length - 1, at < 0 ? (step > 0 ? 0 : marks.length - 1) : at + step)));
        });
    });
    document.addEventListener('pointerdown', (event) => {
        if (!(event.target as Element).closest('[data-grafik]')) semua('.petunjuk-angka').forEach((tip) => (tip.hidden = true));
    });
    // Batang terbaru ada di kanan. Di ponsel, daftar yang bisa digeser dimulai dari sana.
    const wide = pilih('.ramai');
    if (wide) wide.scrollLeft = 0;
}
