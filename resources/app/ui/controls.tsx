import { type ReactNode, useId } from 'react';
import { Icon, type IconName } from '../art/Icon';

export function Stepper({ value, onChange, min = 1, max = 20, label, small }: { value: number; onChange: (value: number) => void; min?: number; max?: number; label: string; small?: boolean }) {
    return (
        <div className={`hitung ${small ? 'kecil' : ''}`} role="group" aria-label={label}>
            <button type="button" onClick={() => onChange(value - 1)} disabled={value <= min} aria-label="Kurangi"><Icon name={value === 1 && min === 0 ? 'hapus' : 'kurang'} size={small ? 18 : 22} /></button>
            <output aria-live="polite">{value}</output>
            <button type="button" onClick={() => onChange(value + 1)} disabled={value >= max} aria-label="Tambah"><Icon name="tambah" size={small ? 18 : 22} /></button>
        </div>
    );
}

export type Choice<T> = { value: T; label: ReactNode; hint?: ReactNode; disabled?: boolean };

/** Pilihan tunggal berupa tombol berjajar. Di baliknya tetap radio biasa, jadi papan ketik dan pembaca layar jalan. */
export function Choices<T extends string | number>({ name, value, options, onChange, legend, className: cls }: { name: string; value: T | null; options: Choice<T>[]; onChange: (value: T) => void; legend: string; className?: string }) {
    const id = useId();

    return (
        <fieldset className={`pilihan ${cls ?? ''}`}>
            <legend className="tersembunyi">{legend}</legend>
            {options.map((o) => (
                <label key={o.value} className={o.disabled ? 'mati' : undefined}>
                    <input type="radio" name={`${id}${name}`} checked={o.value === value} disabled={o.disabled} onChange={() => onChange(o.value)} />
                    <span>{o.label}{o.hint && <small>{o.hint}</small>}</span>
                </label>
            ))}
        </fieldset>
    );
}

type FieldProps = {
    label: string;
    value: string;
    onChange: (value: string) => void;
    error?: string | null;
    hint?: string;
    type?: 'text' | 'tel';
    placeholder?: string;
    autoComplete?: string;
    max?: number;
};

export function Field({ label, value, onChange, error, hint, type = 'text', placeholder, autoComplete, max = 60 }: FieldProps) {
    const id = useId();
    const described = error ? `${id}e` : hint ? `${id}h` : undefined;

    return (
        <div className={`isian ${error ? 'salah' : ''}`}>
            <label htmlFor={id}>{label}</label>
            <input id={id} type="text" inputMode={type} value={value} placeholder={placeholder} autoComplete={autoComplete} maxLength={max}
                aria-invalid={error ? true : undefined} aria-describedby={described} onChange={(e) => onChange(e.currentTarget.value)} />
            {hint && !error && <small id={`${id}h`}>{hint}</small>}
            {error && <small id={`${id}e`} className="isian-galat">{error}</small>}
        </div>
    );
}

export function TextArea({ label, value, onChange, placeholder, max, hint }: { label: string; value: string; onChange: (value: string) => void; placeholder?: string; max: number; hint?: string }) {
    const id = useId();

    return (
        <div className="isian">
            <label htmlFor={id}>{label}</label>
            <textarea id={id} rows={2} maxLength={max} placeholder={placeholder} value={value} onChange={(e) => onChange(e.currentTarget.value)} />
            {hint && <small>{hint}</small>}
        </div>
    );
}

export const Notice = ({ icon = 'info', tone, children }: { icon?: IconName; tone?: 'baik' | 'awas'; children: ReactNode }) => (
    <p className={`catatan-kecil ${tone ?? ''}`}><Icon name={icon} size={20} /><span>{children}</span></p>
);

/** `page` dipakai kalau keadaan kosong ini satu-satunya isi halaman, jadi judulnya menjadi judul halaman. */
export const Empty = ({ art, title, page, children }: { art?: ReactNode; title: string; page?: boolean; children?: ReactNode }) => (
    <div className="kosong">{art}{page ? <h1>{title}</h1> : <h2>{title}</h2>}{children}</div>
);

type WorkProps = { busy: boolean; onClick: () => void; className?: string; disabled?: boolean; children: ReactNode };

/** Tombol yang memutar saat bekerja, supaya tidak ditekan dua kali. */
export const WorkButton = ({ busy, onClick, className: cls, disabled, children }: WorkProps) => (
    <button type="button" onClick={onClick} className={`tombol ${cls ?? ''} ${busy ? 'sibuk' : ''}`} disabled={busy || disabled} aria-busy={busy}>{children}</button>
);
