import type { ReactElement } from 'react';

const SIZES = { sm: 'w-8 h-8 text-xs', md: 'w-10 h-10 text-sm', lg: 'w-12 h-12 text-base' };

/** Two letters for a person: first and last name, the start of one name, the email, or "U". */
function initialsOf(name: string, email: string): string {
    const parts = name.trim().split(' ').filter(Boolean);
    const first = parts[0] ?? '';
    const last = parts[parts.length - 1] ?? '';
    if (parts.length >= 2) return ((first[0] ?? '') + (last[0] ?? '')).toUpperCase();
    if (first) return first.substring(0, 2).toUpperCase();
    return email ? email.substring(0, 2).toUpperCase() : 'U';
}

export default function Avatar({
    name,
    email = '',
    size = 'md',
    className = '',
}: {
    name: string;
    email?: string;
    size?: keyof typeof SIZES;
    className?: string;
}): ReactElement {
    return (
        <div
            className={`${SIZES[size]} flex flex-shrink-0 items-center justify-center rounded-full bg-primary font-semibold text-primary-foreground ${className}`}
        >
            {initialsOf(name, email)}
        </div>
    );
}
