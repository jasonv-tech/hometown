import React, { useEffect, useState } from 'react';
import { toast } from 'sonner';
import { Button } from '@/components/ui/button';
import { Drawer } from '@/components/ui/Drawer';
import { firstError, sendJson, type Json, type Run } from '@/components/security/usePasswordConfirm';
import type { Translate } from '@/portal/copy/use-copy';
import { counted, when, type Delivery, type EventRow } from './types';

/** One event: every delivery attempt with what the endpoint answered, the body as sent, and sending it again. */

type Loaded = Json & { deliveries?: Delivery[] };

function AttemptLine({
    delivery,
    again,
    url,
    t,
    locale,
}: {
    delivery: Delivery;
    again: boolean;
    url: string;
    t: Translate;
    locale: string;
}): React.ReactElement {
    const answer = delivery.status_code === null ? t('webhooks.attempt.noAnswer') : String(delivery.status_code);
    const which = again ? t('webhooks.attempt.again') : t('webhooks.attempt.number', { number: delivery.attempt });
    const tone = delivery.delivered_at ? 'text-emerald-700 dark:text-emerald-400' : 'text-destructive';

    return (
        <li className="px-3 py-2.5 text-sm">
            <div className="flex items-baseline justify-between gap-3">
                <span className={`font-medium ${tone}`}>
                    {answer} · {which}
                    {delivery.duration_ms === null ? null : (
                        <span className="font-normal text-muted-foreground"> · {String(delivery.duration_ms)} ms</span>
                    )}
                </span>
                <span className="shrink-0 text-xs text-muted-foreground tabular-nums">
                    {when(delivery.created_at, locale)}
                </span>
            </div>
            <p className="mt-0.5 truncate font-mono text-xs text-muted-foreground" title={delivery.endpoint ?? ''}>
                {url}
            </p>
            {delivery.error ? <p className="mt-1 text-xs text-foreground">{delivery.error}</p> : null}
            {delivery.next_attempt_at ? (
                <p className="mt-1 text-xs text-muted-foreground">
                    {t('webhooks.attempt.next', { when: when(delivery.next_attempt_at, locale) })}
                </p>
            ) : null}
        </li>
    );
}

function Attempts({
    deliveries,
    endpointUrls,
    t,
    locale,
}: {
    deliveries: Delivery[];
    endpointUrls: Record<string, string>;
    t: Translate;
    locale: string;
}): React.ReactElement {
    if (deliveries.length === 0) {
        return <p className="text-sm text-muted-foreground">{t('webhooks.attempts.empty')}</p>;
    }

    const seen = new Set<string>();
    return (
        <ol className="divide-y divide-border rounded-lg border border-border">
            {deliveries.map((d) => {
                const endpoint = d.endpoint ?? '';
                const again = d.attempt === 1 && seen.has(endpoint);
                seen.add(endpoint);
                return (
                    <AttemptLine
                        key={`${endpoint}-${String(d.attempt)}-${d.created_at ?? ''}`}
                        delivery={d}
                        again={again}
                        url={endpointUrls[endpoint] ?? endpoint}
                        t={t}
                        locale={locale}
                    />
                );
            })}
        </ol>
    );
}

function useEvent(eventId: string | null): { event: Loaded | null; failed: boolean } {
    const [state, setState] = useState<{ id: string | null; event: Loaded | null; failed: boolean }>({
        id: null,
        event: null,
        failed: false,
    });

    useEffect(() => {
        if (eventId === null) return;
        const abort = new AbortController();
        fetch(`/portal/api/developer/webhooks/events/${eventId}`, {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin',
            signal: abort.signal,
        })
            .then(async (res) =>
                res.ok ? ((await res.json()) as { event: Loaded }) : Promise.reject(new Error(String(res.status))),
            )
            .then((body) => {
                setState({ id: eventId, event: body.event, failed: false });
            })
            .catch(() => {
                if (!abort.signal.aborted) setState({ id: eventId, event: null, failed: true });
            });
        return () => {
            abort.abort();
        };
    }, [eventId]);

    return state.id === eventId ? { event: state.event, failed: state.failed } : { event: null, failed: false };
}

interface DrawerProps {
    run: Run;
    t: Translate;
    locale: string;
    endpointUrls: Record<string, string>;
    eventId: string | null;
    onClose: () => void;
    onRedelivered: (row: EventRow) => void;
}

export function EventDrawer({
    run,
    t,
    locale,
    endpointUrls,
    eventId,
    onClose,
    onRedelivered,
}: DrawerProps): React.ReactElement {
    const { event, failed } = useEvent(eventId);
    const [busy, setBusy] = useState(false);
    const { deliveries = [], ...body } = event ?? {};

    const redeliver = async (): Promise<void> => {
        if (eventId === null) return;
        setBusy(true);
        const result = await run(() => sendJson(`/portal/api/developer/events/${eventId}/redeliver`));
        setBusy(false);
        if (result === null) return;
        if (!result.ok) {
            toast.error(firstError(result.data));
            return;
        }
        const queued = Number(result.data['queued'] ?? 0);
        onRedelivered(result.data['event'] as EventRow);
        toast.success(
            queued === 0
                ? t('webhooks.redeliver.none')
                : counted(t, queued, 'webhooks.redeliver.sent.one', 'webhooks.redeliver.sent.many'),
        );
    };

    return (
        <Drawer
            open={eventId !== null}
            onOpenChange={(open) => {
                if (!open) onClose();
            }}
            title={typeof body['type'] === 'string' ? body['type'] : t('webhooks.drawer.event')}
            description={eventId === null ? undefined : <span className="font-mono text-xs">{eventId}</span>}
        >
            {failed ? <p className="px-6 py-5 text-sm text-destructive">{t('webhooks.drawer.failed')}</p> : null}
            {!failed && event === null ? (
                <p className="px-6 py-5 text-sm text-muted-foreground">{t('webhooks.drawer.loading')}</p>
            ) : null}
            {event === null ? null : (
                <div className="space-y-6 px-6 py-5">
                    <section>
                        <div className="mb-2 flex items-center justify-between gap-3">
                            <h3 className="text-sm font-semibold text-foreground">{t('webhooks.drawer.attempts')}</h3>
                            <Button
                                size="sm"
                                variant="outline"
                                onClick={() => void redeliver()}
                                loading={busy}
                                disabled={body['type'] === 'webhook.test'}
                            >
                                {t('webhooks.drawer.sendAgain')}
                            </Button>
                        </div>
                        <Attempts deliveries={deliveries} endpointUrls={endpointUrls} t={t} locale={locale} />
                    </section>
                    <section>
                        <h3 className="mb-2 text-sm font-semibold text-foreground">{t('webhooks.drawer.body')}</h3>
                        <pre className="overflow-x-auto rounded-lg bg-muted px-3 py-2.5 text-xs leading-relaxed text-foreground">
                            {JSON.stringify(body, null, 2)}
                        </pre>
                    </section>
                </div>
            )}
        </Drawer>
    );
}
