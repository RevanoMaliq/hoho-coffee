import { type CSSProperties } from 'react';
import { imageProps, sourceProps } from './images';

export const SIZE = { tegak: [900, 1125], lebar: [1840, 1000] } as const;
export type Shape = keyof typeof SIZE;

type Props = { name: string; shape?: Shape; sizes?: string; eager?: boolean; className?: string; style?: CSSProperties; alt?: string };

/** Gambar besar. Tanpa `shape`, ponsel mendapat potongan tegak dan layar lebar mendapat yang mendatar. */
export function Picture({ name, shape, sizes = '100vw', eager, className, style, alt = '' }: Props) {
    const [width, height] = SIZE[shape ?? 'tegak'];

    return (
        <picture className={className} style={style}>
            {!shape && <source media="(min-width: 700px)" {...sourceProps(`${name}-lebar`, sizes)} width={SIZE.lebar[0]} height={SIZE.lebar[1]} />}
            <img {...imageProps(`${name}-${shape ?? 'tegak'}`, sizes)} width={width} height={height} alt={alt} decoding={eager ? 'sync' : 'async'} fetchPriority={eager ? 'high' : undefined} loading={eager ? undefined : 'lazy'} />
        </picture>
    );
}
