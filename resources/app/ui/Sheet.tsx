import { type PointerEvent, type ReactNode, useEffect, useRef, useState } from 'react';
import { Icon } from '../art/Icon';
import { openSheet } from '../router';

type Props = {
    open: boolean;
    onClose: () => void;
    title: string;
    /** Judul tetap dibacakan pembaca layar walau tidak terlihat. */
    hideTitle?: boolean;
    footer?: ReactNode;
    className?: string;
    /** Salah bila alamat halamannya sendiri yang membuka lembar ini. */
    history?: boolean;
    children: ReactNode;
};

/** Lembar geser dari bawah di ponsel, jendela di tengah pada layar lebar. */
export function Sheet({ open, onClose, title, hideTitle, footer, className: cls, history = true, children }: Props) {
    const dialog = useRef<HTMLDialogElement>(null);
    const body = useRef<HTMLDivElement>(null);
    const release = useRef<(() => void) | null>(null);
    const closeRef = useRef(onClose);
    closeRef.current = onClose;
    const [mounted, setMounted] = useState(open);

    if (open && !mounted) setMounted(true);

    useEffect(() => {
        const node = dialog.current;
        if (!node) return;
        if (open) {
            if (!node.open) {
                node.showModal();
                // Sorotannya ke lembar, bukan ke tombol tutup, supaya pembaca layar mulai dari isinya.
                body.current?.focus({ preventScroll: true });
            }
            document.documentElement.classList.add('terkunci');
            if (history && !release.current) release.current = openSheet(() => {
                release.current = null;
                closeRef.current();
            });
        } else {
            release.current?.();
            release.current = null;
            document.documentElement.classList.remove('terkunci');
            const timer = setTimeout(() => {
                node.close();
                setMounted(false);
            }, 240);

            return () => clearTimeout(timer);
        }
    }, [open, mounted]);

    useEffect(() => () => {
        document.documentElement.classList.remove('terkunci');
    }, []);

    // Menarik gagangnya ke bawah menutup lembar.
    const drag = useRef<{ y: number; at: number } | null>(null);
    const move = (event: PointerEvent) => {
        if (!drag.current || !dialog.current) return;
        const by = Math.max(0, event.clientY - drag.current.y);
        dialog.current.style.setProperty('--tarik', `${by}px`);
    };
    const drop = (event: PointerEvent) => {
        if (!drag.current || !dialog.current) return;
        const by = event.clientY - drag.current.y;
        const fast = by / Math.max(1, Date.now() - drag.current.at) > 0.6;
        drag.current = null;
        dialog.current.classList.remove('ditarik');
        dialog.current.style.removeProperty('--tarik');
        if (by > 120 || (fast && by > 30)) onClose();
    };

    if (!mounted) return null;

    return (
        <dialog
            ref={dialog}
            className={`lembar ${open ? 'buka' : ''} ${cls ?? ''}`}
            aria-label={title}
            onCancel={(e) => {
                e.preventDefault();
                onClose();
            }}
            onClick={(e) => e.target === dialog.current && onClose()}
        >
            <div className="lembar-isi" ref={body} tabIndex={-1}>
                <div
                    className="lembar-gagang"
                    onPointerDown={(e) => {
                        if (innerWidth >= 720 || (e.target as Element).closest('button')) return;
                        drag.current = { y: e.clientY, at: Date.now() };
                        dialog.current?.classList.add('ditarik');
                        (e.currentTarget as Element).setPointerCapture(e.pointerId);
                    }}
                    onPointerMove={move}
                    onPointerUp={drop}
                    onPointerCancel={drop}
                >
                    <span className="gagang" />
                    {!hideTitle && <h2>{title}</h2>}
                    <button type="button" className="bulat lembar-tutup" onClick={onClose} aria-label="Tutup"><Icon name="tutup" /></button>
                </div>
                <div className="lembar-badan">{children}</div>
                {footer && <div className="lembar-kaki">{footer}</div>}
            </div>
        </dialog>
    );
}
