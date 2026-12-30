import { useSignals } from '@preact/signals-react/runtime';
import { useEffect, useRef } from 'react';
import { Icon } from '../art/Icon';
import { dismiss, toasts } from '../state/ui';

/** Kabar sekejap. Memakai popover supaya tetap terlihat di atas lembar geser yang sedang terbuka. */
export function Toasts() {
    useSignals();
    const box = useRef<HTMLDivElement>(null);
    const newest = toasts.value[toasts.value.length - 1]?.id;
    useEffect(() => {
        const node = box.current;
        if (!node?.showPopover) return;
        if (node.matches(':popover-open')) node.hidePopover();
        if (newest !== undefined) node.showPopover();
    }, [newest]);

    return (
        <div ref={box} className="kabar" role="status" aria-live="polite" popover="manual">
            {toasts.value.map((t) => (
                <div key={t.id} className={`kabar-isi ${t.tone ?? ''}`}>
                    <Icon name={t.tone === 'salah' ? 'info' : 'centang'} size={20} />
                    <span>{t.text}</span>
                    {t.action && <button type="button" onClick={() => { t.action!.run(); dismiss(t.id); }}>{t.action.label}</button>}
                </div>
            ))}
        </div>
    );
}
