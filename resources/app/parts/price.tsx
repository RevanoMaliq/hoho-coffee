import type { Product } from '../types';
import { catalog } from '../state/catalog';

const WHY: Record<Product['priceSource'], string | null> = {
    gerai: null,
    'gofood-2023': 'Harga dari menu GoFood April 2023, jadi bisa sudah berubah.',
    ulasan: 'Harga kira-kira dari ulasan pengunjung.',
    perkiraan: 'Harga ini perkiraan. Angka pastinya menunggu gerai.',
};

/** Penjelasan asal harga, atau null bila harganya sudah dipastikan gerai. */
export const priceNote = (product: Product) => (product.priceSource === 'gofood-2023' ? catalog.value.settings.price_note : WHY[product.priceSource]);
