import { useState, type ReactElement } from 'react';
import { cn } from '@/lib/utils';
import { usePageProps } from '@/hooks/usePageProps';
import { Card, CardContent } from '@/components/ui/card';
import { Button } from '@/components/ui/button';
import { CompanyBadge } from '@/components/shared/CompanyBadge';
import { IconCopy, IconEye } from '@/components/icons';
import { brandStyle } from '@/lib/brandColor';
import { formatDate } from '@/lib/formatters';
import { csrfToken } from '@/lib/csrf';
import { ContactLinks } from '@/web/components/shared/ContactLinks';

/** What HubInviteController sends. */
interface InviteData {
    token: string;
    state: 'open' | 'accepted' | 'expired';
    /** guest: no account yet; member: signed in; inviter: the pro who sent it; contractor: signed in as another pro. */
    viewer: 'guest' | 'member' | 'inviter' | 'contractor';
    inviter_name: string | null;
    /** Who the pro wrote it for. */
    first_name: string | null;
    service_type: string | null;
    message: string | null;
    company: {
        name: string | null;
        logo_url: string | null;
        brand_color: string | null;
        phone: string | null;
        email: string | null;
        website: string | null;
    };
    /** Only for the pro who sent it. */
    accepted_by: string | null;
    accepted_at: string | null;
}

const LABEL = 'text-xs font-medium uppercase tracking-wide text-muted-foreground';
const LINK = 'inline-flex min-h-11 items-center font-medium text-foreground underline-offset-4 hover:underline';

function InviteHeading({ company }: { company: InviteData['company'] }): ReactElement {
    return (
        <div className="flex flex-col items-center gap-2 text-center">
            <CompanyBadge
                name={company.name ?? 'Pro'}
                logoUrl={company.logo_url}
                brandColor={company.brand_color}
                size="lg"
            />
            {/* Without a company name the heading already says it. */}
            {company.name ? <p className={cn(LABEL, 'mt-2')}>Invitation</p> : null}
            <h1
                className={cn(
                    'font-display text-xl font-semibold tracking-tight text-balance text-foreground',
                    !company.name && 'mt-2',
                )}
            >
                {company.name ?? 'Invitation'}
            </h1>
            <Contact company={company} className="justify-center text-muted-foreground" />
        </div>
    );
}

/** "Maria from Whitfield Fence", or whichever of the two the invitation has. */
function fromOf(invite: InviteData): string | null {
    const { company } = invite;
    if (invite.inviter_name && company.name) return `${invite.inviter_name} from ${company.name}`;
    return invite.inviter_name ?? company.name;
}

export default function PublicInvite(): ReactElement | null {
    const invite = usePageProps<InviteData | null>('invite', null);
    if (!invite) return null;

    const { company } = invite;
    const from = fromOf(invite);
    const pro = company.name ?? 'the pro who sent it';

    return (
        <div
            className="flex min-h-screen items-center justify-center bg-muted/40 px-4 py-12 dark:bg-background"
            style={brandStyle(company.brand_color)}
        >
            <main className="w-full max-w-md space-y-4">
                {invite.viewer === 'inviter' && invite.state === 'open' ? <InviterPreview /> : null}

                <Card>
                    <div
                        className="h-1.5"
                        style={{ background: company.brand_color ?? 'var(--primary)' }}
                        aria-hidden
                    />
                    <CardContent className="space-y-6 p-6 sm:p-8">
                        <InviteHeading company={company} />

                        {invite.state === 'open' ? <Open invite={invite} from={from} /> : null}
                        {invite.state === 'accepted' ? <Accepted invite={invite} /> : null}
                        {invite.state === 'expired' ? (
                            <p className="text-center text-sm text-pretty text-muted-foreground">
                                This invitation expired. Ask {pro} for a new one.
                            </p>
                        ) : null}
                    </CardContent>
                </Card>

                <p className="text-center text-xs text-muted-foreground">Powered by Hometown Workforce</p>
            </main>
        </div>
    );
}

/** What the invitation is for, and the pro's own words, when they gave them. */
function InviteDetails({ invite }: { invite: InviteData }): ReactElement {
    return (
        <dl className="space-y-3 rounded-lg border border-border bg-muted/40 p-4 text-sm">
            {invite.service_type ? (
                <div>
                    <dt className={LABEL}>Service</dt>
                    <dd className="mt-1 font-medium text-foreground">{invite.service_type}</dd>
                </div>
            ) : null}
            {invite.message ? (
                <div>
                    <dt className={LABEL}>{invite.inviter_name ? `Message from ${invite.inviter_name}` : 'Message'}</dt>
                    <dd className="mt-1 whitespace-pre-wrap text-foreground">{invite.message}</dd>
                </div>
            ) : null}
        </dl>
    );
}

/** The next step for whoever opened it: sign up, accept, or sign out of the pro account first. */
function ViewerActions({ invite, returnHere }: { invite: InviteData; returnHere: string }): ReactElement {
    return (
        <>
            {invite.viewer === 'guest' ? (
                <div className="space-y-1">
                    <Button asChild size="lg" className="w-full">
                        <a href={`/register?invite=${encodeURIComponent(invite.token)}`}>Create account</a>
                    </Button>
                    <p className="text-center text-sm text-muted-foreground">
                        Already have an account?{' '}
                        <a href={`/login?return_to=${returnHere}`} className={LINK}>
                            Sign in
                        </a>
                    </p>
                </div>
            ) : null}

            {invite.viewer === 'member' ? (
                <form method="POST" action={`/hub/invite/${encodeURIComponent(invite.token)}/consume`}>
                    <input type="hidden" name="_token" value={csrfToken()} />
                    <Button type="submit" size="lg" className="w-full">
                        Accept invitation
                    </Button>
                </form>
            ) : null}

            {invite.viewer === 'contractor' ? (
                <form method="POST" action="/logout" className="space-y-3">
                    <input type="hidden" name="_token" value={csrfToken()} />
                    <input type="hidden" name="return_to" value={`/hub/invite/${invite.token}`} />
                    <p className="text-center text-sm text-pretty text-muted-foreground">
                        This invitation is for a customer account, and you're signed in as a pro. Sign out to accept it
                        with a customer account.
                    </p>
                    <Button type="submit" variant="outline" size="lg" className="w-full">
                        Sign out
                    </Button>
                </form>
            ) : null}
        </>
    );
}

function Open({ invite, from }: { invite: InviteData; from: string | null }): ReactElement {
    const returnHere = encodeURIComponent(`/hub/invite/${invite.token}`);
    const invited = from
        ? `${from} invited you to see your quotes, appointments, and invoices online.`
        : "You're invited to see your quotes, appointments, and invoices online.";

    return (
        <>
            <div className="space-y-1 text-center text-sm text-pretty text-muted-foreground">
                {invite.first_name ? <p className="font-medium text-foreground">Hi {invite.first_name},</p> : null}
                <p>{invited}</p>
            </div>

            {invite.service_type || invite.message ? <InviteDetails invite={invite} /> : null}
            <ViewerActions invite={invite} returnHere={returnHere} />
        </>
    );
}

function Accepted({ invite }: { invite: InviteData }): ReactElement {
    if (invite.viewer === 'inviter') {
        return (
            <p className="text-center text-sm text-pretty text-muted-foreground">
                {invite.accepted_by ?? 'Your customer'} accepted this invitation
                {invite.accepted_at
                    ? ` on ${formatDate(invite.accepted_at, { month: 'long', day: 'numeric', year: 'numeric' })}`
                    : ''}
                .
            </p>
        );
    }

    return (
        <div className="space-y-3 text-center">
            <p className="text-sm text-pretty text-muted-foreground">
                This invitation was already accepted. If you accepted it, sign in to see what{' '}
                {invite.company.name ?? 'your pro'} sends you.
            </p>
            {invite.viewer === 'guest' ? (
                <Button asChild size="lg" className="w-full">
                    <a href={`/login?return_to=${encodeURIComponent('/portal/client')}`}>Sign in</a>
                </Button>
            ) : null}
        </div>
    );
}

function InviterPreview() {
    const [copied, setCopied] = useState(false);

    const copy = async () => {
        try {
            await navigator.clipboard.writeText(window.location.href);
            setCopied(true);
        } catch {
            setCopied(false);
        }
    };

    return (
        <div className="flex gap-3 rounded-xl border border-border bg-card px-5 py-4 text-foreground sm:px-8">
            <IconEye className="mt-0.5 size-5 shrink-0" aria-hidden />
            <div className="min-w-0 flex-1 space-y-3">
                <div>
                    <p className="font-semibold">Preview of your invitation</p>
                    <p className="mt-1 text-sm text-pretty text-muted-foreground">
                        Your customer sees this page and creates an account or logs in from it.
                    </p>
                </div>
                <Button variant="outline" onClick={() => void copy()} className="h-11 gap-1.5 sm:h-9">
                    <IconCopy className="size-4" aria-hidden />
                    {copied ? 'Link copied' : 'Copy link'}
                </Button>
            </div>
        </div>
    );
}

function Contact({ company, className }: { company: InviteData['company']; className?: string }) {
    const { phone, email, website } = company;
    if (!phone && !email && !website) return null;
    return <ContactLinks phone={phone} email={email} website={website} className={className} />;
}
