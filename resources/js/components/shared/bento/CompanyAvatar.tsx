import type { ReactElement } from 'react';
import React from 'react';
import { brandInitials } from '@/lib/brandColor';
import { cn } from '@/lib/utils';

export interface CompanyLite {
    id: number;
    name: string;
    logo_url?: string | null;
    brand_color?: string | null;
    primary_specialty?: string | null;
}

interface Props {
    company?: CompanyLite | null | undefined;
    /** Size token. Default md (40px). */
    size?: 'xs' | 'sm' | 'md' | 'lg' | 'xl' | undefined;
    className?: string | undefined;
}

const dims: Record<NonNullable<Props['size']>, string> = {
    xs: 'h-6 w-6 text-[9px]',
    sm: 'h-8 w-8 text-[10px]',
    md: 'h-10 w-10 text-xs',
    lg: 'h-12 w-12 text-sm',
    xl: 'h-16 w-16 text-base',
};

const initials = (name: string) =>
    name
        .split(' ')
        .filter(Boolean)
        .map((w) => w[0]?.toUpperCase())
        .slice(0, 2)
        .join('') || '?';

/** The initials on the brand's tint, or on the muted ground when the company has no brand color. */
function Initials({ company, className }: { company: Props['company']; className: string }): ReactElement {
    const brand = brandInitials(company?.brand_color);
    const style: React.CSSProperties = brand
        ? ({
              backgroundColor: brand.tint,
              '--initials': brand.light,
              '--initials-dark': brand.dark,
          } as React.CSSProperties)
        : { backgroundColor: 'var(--muted)', color: 'var(--foreground)' };
    return (
        <div
            className={cn(
                'flex shrink-0 items-center justify-center rounded-xl font-semibold',
                brand && 'text-(--initials) dark:text-(--initials-dark)',
                className,
            )}
            style={style}
            aria-label={company?.name ?? 'Contractor'}
        >
            {initials(company?.name ?? 'C')}
        </div>
    );
}

/**
 * CompanyAvatar, rounded-square avatar that prefers a logo, falls back to initials tinted with the company's brand
 * color (or the active portal accent if missing). Used in: client dashboard hero, favorites grid, appointment lists,
 * contractor cards.
 */
export function CompanyAvatar({ company, size = 'md', className }: Props): ReactElement {
    const sizeClass = dims[size];
    if (company?.logo_url) {
        return (
            <img
                src={company.logo_url}
                alt={company.name}
                className={cn('shrink-0 rounded-xl object-cover', sizeClass, className)}
            />
        );
    }
    return <Initials company={company} className={cn(sizeClass, className)} />;
}
