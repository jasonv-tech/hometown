import type React from 'react';

/** The WebP beside a PNG or JPEG of the same name, for each entry of a src or srcSet. */
function toWebp(sources: string): string {
    return sources.replace(/\.(png|jpe?g)(?=\s|,|$)/gi, '.webp');
}

type PictureProps = React.ImgHTMLAttributes<HTMLImageElement> & { src: string; alt: string };

/** An image served as WebP (a fifth of the PNG) with the original as the fallback; the <picture> takes no box. */
export function Picture({ src, srcSet, sizes, alt, ...img }: PictureProps): React.ReactElement {
    return (
        <picture className="contents">
            <source type="image/webp" srcSet={toWebp(srcSet ?? src)} sizes={sizes} />
            <img src={src} srcSet={srcSet} sizes={sizes} alt={alt} {...img} />
        </picture>
    );
}
