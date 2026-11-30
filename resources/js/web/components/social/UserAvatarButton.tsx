import { useState, type ReactElement } from 'react';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { IconUser } from '@/components/icons';
import { cn } from '@/lib/utils';
import { PublicProfileModal } from './PublicProfileModal';

interface Props {
    userId: number | null | undefined;
    name?: string | null | undefined;
    avatarUrl?: string | null | undefined;
    size?: 'sm' | 'md' | 'lg' | undefined;
    className?: string | undefined;
    withName?: boolean | undefined;
}

const SIZE_CLASS = { sm: 'h-7 w-7', md: 'h-9 w-9', lg: 'h-12 w-12' } as const;

/** Letters only: someone known by a phone number gets the person icon, not "(6". */
function initialsOf(name: string | null | undefined): string {
    return (name ?? '')
        .split(/\s+/)
        .filter((word) => /^\p{L}/u.test(word))
        .map((word) => word.charAt(0))
        .join('')
        .slice(0, 2)
        .toUpperCase();
}

function AvatarFace({
    name,
    avatarUrl,
    size,
}: {
    name: Props['name'];
    avatarUrl: Props['avatarUrl'];
    size: keyof typeof SIZE_CLASS;
}): ReactElement {
    const initials = initialsOf(name);
    return (
        <Avatar className={cn(SIZE_CLASS[size], 'shrink-0')}>
            {avatarUrl ? <AvatarImage src={avatarUrl} alt={name ?? 'avatar'} /> : null}
            <AvatarFallback className="text-xs">
                {initials || <IconUser className="h-4 w-4" aria-hidden />}
            </AvatarFallback>
        </Avatar>
    );
}

/**
 * Tappable avatar (and optional name) that opens a public profile modal.
 * Drop-in replacement anywhere user identity is rendered. Falls back to a
 * non-clickable avatar if userId is missing.
 */
export function UserAvatarButton({
    userId,
    name,
    avatarUrl,
    size = 'md',
    className,
    withName = false,
}: Props): ReactElement {
    const [open, setOpen] = useState(false);

    const avatar = <AvatarFace name={name} avatarUrl={avatarUrl} size={size} />;

    if (!userId) {
        return withName ? (
            <span className={cn('inline-flex items-center gap-2', className)}>
                {avatar}
                <span className="text-sm font-medium">{name}</span>
            </span>
        ) : (
            avatar
        );
    }

    return (
        <>
            <button
                type="button"
                onClick={(e) => {
                    e.stopPropagation();
                    setOpen(true);
                }}
                className={cn(
                    'inline-flex items-center gap-2 rounded-md transition-opacity hover:opacity-80 focus:ring-2 focus:ring-ring/40 focus:outline-none',
                    className,
                )}
                aria-label={`Open profile for ${name ?? 'user'}`}
            >
                {avatar}
                {withName && name ? <span className="text-sm font-medium">{name}</span> : null}
            </button>
            <PublicProfileModal userId={userId} open={open} onOpenChange={setOpen} />
        </>
    );
}
