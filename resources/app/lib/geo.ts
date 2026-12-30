import type { Catalog, Place, Store } from '../types';

/** Jarak garis lurus dalam kilometer. */
export function straight(a: [number, number], b: [number, number]): number {
    const rad = Math.PI / 180;
    const h = Math.sin(((a[0] - b[0]) * rad) / 2) ** 2 + Math.cos(a[0] * rad) * Math.cos(b[0] * rad) * Math.sin(((a[1] - b[1]) * rad) / 2) ** 2;

    return 12742 * Math.asin(Math.sqrt(h));
}

export function pointOf(place: Pick<Place, 'area' | 'lat' | 'lng'>, areas: Catalog['areas']): [number, number] | null {
    if (place.lat !== null && place.lng !== null) return [place.lat, place.lng];

    return place.area ? (areas[place.area] ?? null) : null;
}

/** Perkiraan jarak jalan: garis lurus ditambah 30 persen. Sama dengan App\Services\Pricing::distance. */
export function distanceTo(store: Store, place: Pick<Place, 'area' | 'lat' | 'lng'>, areas: Catalog['areas']): number | null {
    const point = pointOf(place, areas);
    if (!point || store.lat === null || store.lng === null) return null;

    return Math.max(0.5, Math.round(straight(point, [store.lat, store.lng]) * 13) / 10);
}

export const distanceText = (km: number) => `${km.toLocaleString('id-ID', { maximumFractionDigits: km < 10 ? 1 : 0 })} km`;

/** Lokasi hanya dibaca setelah pembeli menekan tombolnya. */
export function locate(): Promise<[number, number]> {
    return new Promise((resolve, reject) => {
        if (!('geolocation' in navigator)) return reject(new Error('Ponsel ini tidak bisa membagikan lokasi. Pilih daerahmu dari daftar.'));
        navigator.geolocation.getCurrentPosition(
            (p) => resolve([Math.round(p.coords.latitude * 1e4) / 1e4, Math.round(p.coords.longitude * 1e4) / 1e4]),
            (e) => reject(new Error(e.code === e.PERMISSION_DENIED ? 'Izin lokasi belum diberikan. Pilih daerahmu dari daftar.' : 'Lokasi belum terbaca. Pilih daerahmu dari daftar.')),
            { enableHighAccuracy: false, timeout: 8000, maximumAge: 300_000 },
        );
    });
}
