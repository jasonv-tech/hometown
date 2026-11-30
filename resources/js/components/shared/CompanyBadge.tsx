import type { CSSProperties, ReactElement } from 'react';
import { brandInitials } from '@/lib/brandColor';
import { cn } from '@/lib/utils';

interface CompanyBadgeProps {
    name: string;
    logoUrl?: string | null | undefined;
    /** The pro's color: the initials are drawn in it, readable in both themes. */
    brandColor?: string | null | undefined;
    size?: 'sm' | 'md' | 'lg' | undefined;
    className?: string | undefined;
}

const sizes = {
    sm: 'h-8 w-8 text-xs',
    md: 'h-10 w-10 text-sm',
    lg: 'h-12 w-12 text-base',
};

/**
 * A pro's logo, or their initials. The same square as CompanyAvatar on the customer's home: the pro was round on their
 * quote and square on the home, and their initials read at 4.17:1 on the dark quote page.
 */
export function CompanyBadge({ name, logoUrl, brandColor, size = 'md', className }: CompanyBadgeProps): ReactElement {
    const initials = name
        .split(/\s+/)
        .slice(0, 2)
        .map((w) => w[0]?.toUpperCase() ?? '')
        .join('');

    if (logoUrl) {
        return (
            <img src={logoUrl} alt={name} className={cn('shrink-0 rounded-xl object-cover', sizes[size], className)} />
        );
    }

    const brand = brandInitials(brandColor);

    return (
        <div
            className={cn(
                'flex shrink-0 items-center justify-center rounded-xl font-semibold',
                brand ? 'text-(--initials) dark:text-(--initials-dark)' : 'bg-muted text-foreground',
                sizes[size],
                className,
            )}
            style={
                brand
                    ? ({
                          backgroundColor: brand.tint,
                          '--initials': brand.light,
                          '--initials-dark': brand.dark,
                      } as CSSProperties)
                    : undefined
            }
        >
            {initials}
        </div>
    );
}
