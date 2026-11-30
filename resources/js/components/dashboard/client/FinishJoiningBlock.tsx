import type { ReactElement } from 'react';
import { BentoTile } from '@/components/shared/bento';
import { Button } from '@/components/ui/button';
import { IconMail, IconUserPlus } from '@/components/icons';

export interface PendingInvite {
    company_name: string | null;
    email: string;
    /** Set once the email is verified: the invitation is accepted on its own page. */
    accept_url?: string | null;
}

interface Props {
    invite: PendingInvite | null;
}

/** An email address that wraps before the @ on a narrow screen, not mid-word. */
function Email({ address }: { address: string }) {
    const at = address.indexOf('@');
    if (at < 0) return <>{address}</>;
    return (
        <span className="break-words">
            {address.slice(0, at)}
            <wbr />
            {address.slice(at)}
        </span>
    );
}

/**
 * An invitation waiting on this account. Before the email is verified, the
 * pro is added once it is, and this says so. After, the customer reviews the
 * invitation and accepts it there. Renders nothing for everyone else.
 */
export function FinishJoiningBlock({ invite }: Props): ReactElement | null {
    if (!invite) return null;
    const pro = invite.company_name ?? 'your pro';
    const review = !!invite.accept_url;
    return (
        <BentoTile col={{ base: 12 }}>
            <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between sm:gap-4">
                <div className="flex items-start gap-2.5">
                    <span className="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-portal-accent-soft text-foreground">
                        {review ? <IconUserPlus size={16} stroke={1.75} /> : <IconMail size={16} stroke={1.75} />}
                    </span>
                    <div className="min-w-0">
                        <h2 className="font-display text-base font-semibold tracking-tight text-foreground">
                            Connect with {pro}
                        </h2>
                        <p className="mt-0.5 text-xs text-pretty text-muted-foreground">
                            {review ? (
                                <>
                                    They invited you to see their quotes, appointments, and invoices here. Review the
                                    invitation to accept it.
                                </>
                            ) : (
                                <>
                                    Enter the code we sent to <Email address={invite.email} />, or ask for a new one.
                                    Then their quotes, appointments, and invoices show up in your account.
                                </>
                            )}
                        </p>
                    </div>
                </div>
                <Button
                    asChild
                    size="sm"
                    className="ml-10.5 h-11 self-start bg-portal-accent text-portal-accent-fg hover:opacity-90 sm:ml-0 sm:h-9 sm:self-center"
                >
                    <a href={invite.accept_url ?? '/verify-email'}>{review ? 'Review invitation' : 'Enter code'}</a>
                </Button>
            </div>
        </BentoTile>
    );
}
