import React, { useState } from 'react';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { firstError, sendJson, type Run } from '@/components/security/usePasswordConfirm';
import type { CopyKey, Translate } from '@/portal/copy/use-copy';
import type { Endpoint, Environment } from './types';

/** Adds an endpoint to the environment shown, or changes one; the server checks the URL before saving it. */

/** Each event type with the key of its description. The server's list decides which ones are offered. */
const EVENT_GROUPS: { label: CopyKey; types: Record<string, CopyKey> }[] = [
    {
        label: 'webhooks.group.estimates',
        types: {
            'estimate.completed': 'webhooks.event.estimate.completed',
            'estimate.failed': 'webhooks.event.estimate.failed',
        },
    },
    {
        label: 'webhooks.group.credits',
        types: {
            'credits.low': 'webhooks.event.credits.low',
            'credits.exhausted': 'webhooks.event.credits.exhausted',
        },
    },
    {
        label: 'webhooks.group.invoices',
        types: {
            'invoice.paid': 'webhooks.event.invoice.paid',
            'invoice.payment_failed': 'webhooks.event.invoice.payment_failed',
        },
    },
    {
        label: 'webhooks.group.keys',
        types: {
            'api_key.rotated': 'webhooks.event.api_key.rotated',
            'api_key.expiring': 'webhooks.event.api_key.expiring',
            'api_key.suspicious_activity': 'webhooks.event.api_key.suspicious_activity',
        },
    },
];

const DEFAULT_EVENTS = ['estimate.completed', 'estimate.failed'];

/** The groups with at least one event this account can receive, and only those events. */
function offered(eventTypes: string[]): { label: CopyKey; types: [string, CopyKey][] }[] {
    return EVENT_GROUPS.map((group) => ({
        label: group.label,
        types: Object.entries(group.types).filter(([type]) => eventTypes.includes(type)),
    })).filter((group) => group.types.length > 0);
}

interface FormProps {
    run: Run;
    t: Translate;
    editing: Endpoint | 'new' | null;
    environment: Environment;
    eventTypes: string[];
    onClose: () => void;
    onSaved: (endpoint: Endpoint, secret?: string) => void;
}

function EventChoices({
    eventTypes,
    chosen,
    onToggle,
    t,
}: {
    eventTypes: string[];
    chosen: string[];
    onToggle: (type: string, on: boolean) => void;
    t: Translate;
}): React.ReactElement {
    return (
        <fieldset>
            <legend className="mb-3 text-sm font-medium">{t('webhooks.form.events')}</legend>
            <div className="grid gap-x-6 gap-y-4 sm:grid-cols-2">
                {offered(eventTypes).map((group) => (
                    <div key={group.label}>
                        <p className="mb-1.5 text-xs font-medium tracking-wide text-muted-foreground uppercase">
                            {t(group.label)}
                        </p>
                        <div className="space-y-1.5">
                            {group.types.map(([type, about]) => (
                                <div key={type} className="flex items-start gap-2.5 text-sm">
                                    <Checkbox
                                        id={`event-${type}`}
                                        className="mt-0.5"
                                        checked={chosen.includes(type)}
                                        onCheckedChange={(on) => {
                                            onToggle(type, on === true);
                                        }}
                                    />
                                    <label htmlFor={`event-${type}`}>
                                        <span className="font-mono text-xs text-foreground">{type}</span>
                                        <span className="block text-xs text-muted-foreground">{t(about)}</span>
                                    </label>
                                </div>
                            ))}
                        </div>
                    </div>
                ))}
            </div>
        </fieldset>
    );
}

function useEndpointForm({
    run,
    editing,
    environment,
    onSaved,
}: Pick<FormProps, 'run' | 'editing' | 'environment' | 'onSaved'>) {
    const existing = editing !== null && editing !== 'new' ? editing : null;
    const [url, setUrl] = useState('');
    const [description, setDescription] = useState('');
    const [chosen, setChosen] = useState<string[]>(DEFAULT_EVENTS);
    const [error, setError] = useState<string | null>(null);
    const [busy, setBusy] = useState(false);
    const [openedFor, setOpenedFor] = useState<Endpoint | 'new' | null>(null);

    if (editing !== openedFor) {
        setOpenedFor(editing);
        setUrl(existing?.url ?? '');
        setDescription(existing?.description ?? '');
        setChosen(existing?.events ?? DEFAULT_EVENTS);
        setError(null);
    }

    const submit = async (): Promise<void> => {
        setBusy(true);
        setError(null);
        const body = { url: url.trim(), description: description.trim() || null, events: chosen };
        const result = await run(() =>
            existing
                ? sendJson(`/portal/api/developer/webhooks/${existing.id}`, 'PATCH', body)
                : sendJson('/portal/api/developer/webhooks', 'POST', { ...body, environment }),
        );
        setBusy(false);
        if (result === null) return;
        if (!result.ok) {
            setError(firstError(result.data));
            return;
        }
        const secret = result.data['secret'];
        onSaved(result.data['endpoint'] as Endpoint, typeof secret === 'string' ? secret : undefined);
    };

    return { existing, url, setUrl, description, setDescription, chosen, setChosen, error, busy, submit };
}

function EndpointFields({ form, t }: { form: ReturnType<typeof useEndpointForm>; t: Translate }): React.ReactElement {
    return (
        <>
            <div className="space-y-1.5">
                <Label htmlFor="endpoint-url">{t('webhooks.form.url')}</Label>
                <Input
                    id="endpoint-url"
                    type="url"
                    inputMode="url"
                    value={form.url}
                    onChange={(e) => {
                        form.setUrl(e.target.value);
                    }}
                    placeholder="https://example.com/hooks/hometown"
                    maxLength={2048}
                    aria-invalid={form.error !== null}
                    aria-describedby={form.error === null ? undefined : 'endpoint-url-error'}
                />
                {form.error === null ? null : (
                    <p id="endpoint-url-error" role="alert" className="text-sm text-destructive">
                        {form.error}
                    </p>
                )}
            </div>
            <div className="space-y-1.5">
                <Label htmlFor="endpoint-description">{t('webhooks.form.description')}</Label>
                <Input
                    id="endpoint-description"
                    value={form.description}
                    onChange={(e) => {
                        form.setDescription(e.target.value);
                    }}
                    placeholder={t('webhooks.form.descriptionPlaceholder')}
                    maxLength={120}
                />
            </div>
        </>
    );
}

export function EndpointForm({
    run,
    editing,
    environment,
    eventTypes,
    onClose,
    onSaved,
    t,
}: FormProps): React.ReactElement {
    const form = useEndpointForm({ run, editing, environment, onSaved });
    const copy = form.existing
        ? { title: t('webhooks.form.editTitle'), about: t('webhooks.form.editAbout'), save: t('common.save') }
        : {
              title: t(environment === 'live' ? 'webhooks.form.newLive' : 'webhooks.form.newTest'),
              about: t('webhooks.form.newAbout'),
              save: t('webhooks.add'),
          };

    return (
        <Dialog
            open={editing !== null}
            onOpenChange={(open) => {
                if (!open) onClose();
            }}
        >
            <DialogContent className="flex max-h-[90vh] flex-col gap-0 p-0 sm:max-w-2xl">
                <form
                    onSubmit={(e) => {
                        e.preventDefault();
                        void form.submit();
                    }}
                    className="flex min-h-0 flex-col"
                >
                    <div className="min-h-0 space-y-4 overflow-y-auto p-6">
                        <DialogHeader>
                            <DialogTitle>{copy.title}</DialogTitle>
                            <DialogDescription>{copy.about}</DialogDescription>
                        </DialogHeader>
                        <EndpointFields form={form} t={t} />
                        <EventChoices
                            eventTypes={eventTypes}
                            chosen={form.chosen}
                            t={t}
                            onToggle={(type, on) => {
                                form.setChosen((list) => (on ? [...list, type] : list.filter((item) => item !== type)));
                            }}
                        />
                    </div>
                    <DialogFooter className="border-t border-border bg-background px-6 py-4">
                        <Button type="button" variant="outline" onClick={onClose}>
                            {t('common.cancel')}
                        </Button>
                        <Button
                            type="submit"
                            loading={form.busy}
                            disabled={form.url.trim() === '' || form.chosen.length === 0}
                        >
                            {copy.save}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
