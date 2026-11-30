import type { FormEvent, ReactElement } from 'react';
import { IconSend } from '@/components/icons';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { formatPhone } from '@/lib/formatters';
import { clientName, textsOff, type Thread } from './threads';

const LINK = 'font-medium text-foreground underline-offset-4 hover:underline';

/** A customer who texted STOP: say so, and give the number to call instead. */
function TextsOffNote({ thread }: { thread: Thread }): ReactElement {
    const phone = thread.client?.phone;
    const named = Boolean(thread.client?.first_name || thread.client?.last_name);
    if (named) {
        return (
            <p role="status" className="mb-2 text-sm text-foreground">
                {clientName(thread)} turned off texts from your line, so you can’t text them.
                {phone ? (
                    <>
                        {' '}
                        Call them at{' '}
                        <a className={LINK} href={`tel:${phone}`}>
                            {formatPhone(phone)}
                        </a>
                        .
                    </>
                ) : null}
            </p>
        );
    }
    // Known only by the number, the header already gives it: it is not said twice.
    return (
        <p role="status" className="mb-2 text-sm text-foreground">
            Texts to this number are off, so you can’t text them.{' '}
            {phone ? (
                <a className={LINK} href={`tel:${phone}`}>
                    Call them instead.
                </a>
            ) : (
                'Call them instead.'
            )}
        </p>
    );
}

/** Who answers a text conversation now, and the way to give it back to Homie. */
function SmsNote({
    thread,
    switching,
    onHomie,
}: {
    thread: Thread;
    switching: boolean;
    onHomie: () => void;
}): ReactElement {
    const who = clientName(thread, 'the customer');
    let note = `You’re answering ${who}. Your reply is texted from your line.`;
    if (!thread.homie_available) note = `Your reply is texted to ${who} from your line.`;
    else if (thread.ai_answering)
        note = `Homie is answering ${who}. If you reply, it’s texted from your line and you take over.`;
    return (
        <div className="mb-2 flex flex-wrap items-center justify-between gap-x-3 gap-y-1">
            <p className="min-w-0 text-xs text-muted-foreground">{note}</p>
            {thread.homie_available && !thread.ai_answering && (
                <Button
                    type="button"
                    variant="ghost"
                    size="sm"
                    className="h-8 shrink-0 px-2 text-xs"
                    loading={switching}
                    onClick={onHomie}
                >
                    Let Homie answer again
                </Button>
            )}
        </div>
    );
}

function Notice({
    thread,
    switching,
    onHomie,
}: {
    thread: Thread;
    switching: boolean;
    onHomie: () => void;
}): ReactElement | null {
    if (textsOff(thread)) return <TextsOffNote thread={thread} />;
    if (thread.channel === 'sms') return <SmsNote thread={thread} switching={switching} onHomie={onHomie} />;
    return null;
}

export default function Composer({
    thread,
    draft,
    setDraft,
    sending,
    switching,
    error,
    onSend,
    onHomie,
}: {
    thread: Thread;
    draft: string;
    setDraft: (value: string) => void;
    sending: boolean;
    switching: boolean;
    error: string | null;
    onSend: () => void;
    onHomie: () => void;
}): ReactElement {
    const off = textsOff(thread);
    const submit = (e: FormEvent) => {
        e.preventDefault();
        onSend();
    };
    return (
        <form onSubmit={submit} className="border-t border-border bg-background p-3">
            <Notice thread={thread} switching={switching} onHomie={onHomie} />
            {error && (
                <p role="alert" className="mb-2 text-sm text-destructive">
                    {error}
                </p>
            )}
            <div className="flex gap-2">
                <Input
                    value={draft}
                    onChange={(e) => {
                        setDraft(e.target.value);
                    }}
                    placeholder={off ? 'Texts are off' : `Message ${clientName(thread, 'your customer')}`}
                    aria-label={`Message ${clientName(thread, 'your customer')}`}
                    disabled={sending || off}
                    className="h-10"
                />
                {/* The same square send button as the customer's chat. */}
                <Button
                    type="submit"
                    size="icon"
                    loading={sending}
                    disabled={!draft.trim() || off}
                    className="size-10 shrink-0"
                    aria-label="Send"
                >
                    <IconSend size={16} stroke={1.75} aria-hidden="true" />
                </Button>
            </div>
        </form>
    );
}
