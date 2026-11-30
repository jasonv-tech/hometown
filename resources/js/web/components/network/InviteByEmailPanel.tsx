import { useState, type FormEvent, type ReactElement } from 'react';
import { Check, UserPlus } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { inviteByEmail } from './requests';

const LABEL = 'text-xs font-medium tracking-wider text-muted-foreground uppercase';

function SharedLink({ url }: { url: string }): ReactElement {
    const copy = (): void => {
        navigator.clipboard.writeText(url).catch(() => undefined);
    };
    return (
        <div className="mt-5 rounded-xl border border-foreground/25 bg-muted p-4">
            <p className="text-xs font-semibold tracking-wider text-foreground uppercase">Share this link</p>
            <div className="mt-2 flex flex-col gap-2 sm:flex-row">
                <Input readOnly value={url} className="font-mono text-xs" />
                <Button type="button" variant="outline" onClick={copy}>
                    <Check className="h-4 w-4" /> Copy
                </Button>
            </div>
            <p className="mt-2 text-xs text-muted-foreground">
                Any pro who signs up with this link is connected to you, and you get the XP as soon as they register.
            </p>
        </div>
    );
}

export default function InviteByEmailPanel(): ReactElement {
    const [email, setEmail] = useState('');
    const [note, setNote] = useState('');
    const [busy, setBusy] = useState(false);
    const [inviteUrl, setInviteUrl] = useState<string | null>(null);

    const submit = async (e: FormEvent): Promise<void> => {
        e.preventDefault();
        if (!email.trim()) return;
        setBusy(true);
        try {
            const url = await inviteByEmail(email.trim(), note.trim());
            if (url) setInviteUrl(url);
        } finally {
            setBusy(false);
        }
    };

    return (
        <Card className="shadow-sm">
            <CardHeader>
                <CardTitle className="text-base font-semibold">Invite a pro by email</CardTitle>
                <CardDescription>
                    Reward: when they sign up, you earn 50 XP. When they complete their first job on the platform, you
                    earn another 100 XP.
                </CardDescription>
            </CardHeader>
            <CardContent>
                <form onSubmit={(e) => void submit(e)} className="space-y-3">
                    <div>
                        <label className={LABEL} htmlFor="invite-email">
                            Their email
                        </label>
                        <Input
                            id="invite-email"
                            type="email"
                            value={email}
                            onChange={(e) => {
                                setEmail(e.target.value);
                            }}
                            placeholder="contractor@example.com"
                            required
                        />
                    </div>
                    <div>
                        <label className={LABEL} htmlFor="invite-note">
                            Note (optional)
                        </label>
                        <Input
                            id="invite-note"
                            value={note}
                            onChange={(e) => {
                                setNote(e.target.value);
                            }}
                            placeholder="Hey Diego, join us on Hometown Workforce. We pass each other jobs."
                            maxLength={500}
                        />
                    </div>
                    <Button type="submit" loading={busy}>
                        <UserPlus className="h-4 w-4" /> Generate invite link
                    </Button>
                </form>
                {inviteUrl ? <SharedLink url={inviteUrl} /> : null}
            </CardContent>
        </Card>
    );
}
