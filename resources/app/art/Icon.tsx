import PATHS from './ikon.json';

/** Ikon digambar satu keluarga: garis 1.6, ujung bulat, kisi 24. Daftarnya dipakai bersama panel (components/ikon.blade.php). */
export type IconName = keyof typeof PATHS;

export const Icon = ({ name, className, size = 24 }: { name: IconName; className?: string; size?: number }) => (
    <svg viewBox="0 0 24 24" width={size} height={size} className={className ? `ikon ${className}` : 'ikon'} fill="none" stroke="currentColor" strokeWidth="1.6" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true"><path d={PATHS[name]} /></svg>
);
