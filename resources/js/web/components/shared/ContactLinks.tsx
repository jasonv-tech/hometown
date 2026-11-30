import type { ReactElement } from 'react';
import { IconMail, IconPhone, IconWorld } from '@/components/icons';
import { formatPhone } from '@/lib/formatters';
import { cn } from '@/lib/utils';

/** "maria.lopez@example.com" may wrap after the name, not in the middle of it. */
export function Email({ address }: { address: string }): ReactElement {
    const at = address.lastIndexOf('@');
    if (at < 1) return <>{address}</>;
    return (
        <>
            {address.slice(0, at)}
            <wbr />
            {address.slice(at)}
        </>
    );
}

interface ContactLinksProps {
    phone?: string | null;
    email?: string | null;
    website?: string | null;
    className?: string | undefined;
    /** The quote sets them in medium weight, next to its figures. */
    strong?: boolean;
}

/** A business's phone, email and site, each one tap away; the ones it has not listed are left out. */
export function ContactLinks({ phone, email, website, className, strong = false }: ContactLinksProps): ReactElement {
    const link = cn(
        'inline-flex min-w-0 items-center gap-1.5 py-1 underline-offset-4 hover:underline',
        strong && 'font-medium',
    );

    return (
        <div className={cn('flex flex-wrap gap-x-4 text-sm', className)}>
            {phone ? (
                <a href={`tel:${phone}`} className={link}>
                    <IconPhone className="size-4 shrink-0" aria-hidden />
                    {formatPhone(phone)}
                </a>
            ) : null}
            {email ? (
                <a href={`mailto:${email}`} className={link}>
                    <IconMail className="size-4 shrink-0" aria-hidden />
                    <span className="break-words">
                        <Email address={email} />
                    </span>
                </a>
            ) : null}
            {website ? (
                <a
                    href={/^https?:\/\//i.test(website) ? website : `https://${website}`}
                    className={link}
                    target="_blank"
                    rel="noopener noreferrer"
                >
                    <IconWorld className="size-4 shrink-0" aria-hidden />
                    <span className="break-words">{website.replace(/^https?:\/\//i, '').replace(/\/$/, '')}</span>
                </a>
            ) : null}
        </div>
    );
}
