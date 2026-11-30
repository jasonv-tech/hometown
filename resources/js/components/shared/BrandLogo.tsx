import React from 'react';
import { Picture } from '@/components/shared/Picture';

/**
 * The Hometown Workforce logo, with its black "WORKFORCE" letters for the light pages. Sized for where it shows (at
 * most 260 pixels wide, 720 for sharp screens), not the 1,925-pixel master; lazy, as it is rarely above the fold.
 */
export function BrandLogo({ className }: { className?: string }): React.ReactElement {
    return (
        <Picture
            width={480}
            height={118}
            sizes="260px"
            loading="lazy"
            decoding="async"
            alt="Hometown Workforce"
            src="/images/title-card.png"
            srcSet="/images/title-card.png 480w, /images/title-card-3x.png 720w"
            {...(className === undefined ? {} : { className })}
        />
    );
}
