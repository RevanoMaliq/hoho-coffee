import { type RefObject, useEffect, useState } from 'react';

/** Benar setelah elemennya terlihat, lalu tetap benar. Dipakai untuk gerakan yang cukup diputar sekali. */
export function useSeen(ref: RefObject<Element | null>, share = 0.35): boolean {
    const [seen, setSeen] = useState(false);
    useEffect(() => {
        const node = ref.current;
        if (!node || seen) return;
        const watch = new IntersectionObserver((entries) => entries.some((e) => e.isIntersecting) && setSeen(true), { threshold: share });
        watch.observe(node);

        return () => watch.disconnect();
    }, [seen]);

    return seen;
}

export const calm = () => matchMedia('(prefers-reduced-motion: reduce)').matches;
