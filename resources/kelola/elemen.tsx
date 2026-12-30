import type { ReactElement } from 'react';
import { createRoot, type Root } from 'react-dom/client';
import { Art } from '../app/parts/Art';
import { Qr } from '../app/ui/Qr';

/** Elemen yang isinya digambar React, supaya halaman Blade cukup menulis satu tag. */
abstract class Gambar extends HTMLElement {
    private akar: Root | null = null;
    connectedCallback() { this.lukis(); }
    attributeChangedCallback() { if (this.isConnected) this.lukis(); }
    protected abstract isi(): ReactElement;
    private lukis() { (this.akar ??= createRoot(this)).render(this.isi()); }
}

/** <gambar-menu art="aren-latte" jenis="minuman" foto="" pengaruh="panas,espresso"> */
class GambarMenu extends Gambar {
    static observedAttributes = ['art', 'jenis', 'foto', 'pengaruh'];
    protected isi() {
        this.classList.add('gambar-menu');

        return <Art art={this.getAttribute('art')} kind={this.getAttribute('jenis') === 'makanan' ? 'makanan' : 'minuman'} photo={this.getAttribute('foto')} effects={this.getAttribute('pengaruh')?.split(',').filter(Boolean) ?? []} sizes="90px" />;
    }
}

/** <kode-qr nilai="https://..." nama="Meja 4"> */
class KodeQr extends Gambar {
    protected isi() {
        return <Qr value={this.getAttribute('nilai') ?? ''} title={this.getAttribute('nama') ?? 'Kode QR'} color="#000" />;
    }
}

customElements.define('gambar-menu', GambarMenu);
customElements.define('kode-qr', KodeQr);
