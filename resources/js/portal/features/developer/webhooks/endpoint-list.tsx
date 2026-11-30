import React from 'react';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { IconDots } from '@/components/icons';
import type { Translate } from '@/portal/copy/use-copy';
import { counted, type Endpoint } from './types';

/** One line per endpoint: its URL, what it listens to, its state and what can be done with it. */

export interface EndpointActions {
    test: (endpoint: Endpoint) => void;
    edit: (endpoint: Endpoint) => void;
    rotate: (endpoint: Endpoint) => void;
    toggle: (endpoint: Endpoint) => void;
    remove: (endpoint: Endpoint) => void;
}

function StatusPill({ label, tone }: { label: string; tone: string }): React.ReactElement {
    return (
        <span className={`inline-flex items-center gap-1.5 rounded-full px-2 py-0.5 text-xs font-medium ${tone}`}>
            <span aria-hidden="true" className="size-1.5 rounded-full bg-current" />
            {label}
        </span>
    );
}

interface LineProps {
    endpoint: Endpoint;
    actions: EndpointActions;
    t: Translate;
}

function endpointState(e: Endpoint, t: Translate): { label: string; detail: string | null; tone: string } {
    if (e.status === 'disabled') {
        return {
            label: t('webhooks.state.disabled'),
            detail:
                e.disabled_reason === 'failed_deliveries'
                    ? t('webhooks.state.failedDeliveries')
                    : t('webhooks.state.disabledByYou'),
            tone:
                e.disabled_reason === 'failed_deliveries'
                    ? 'bg-destructive/10 text-destructive'
                    : 'bg-muted text-muted-foreground',
        };
    }
    if (e.consecutive_failures > 0) {
        return {
            label: t('webhooks.state.failing'),
            detail: counted(t, e.consecutive_failures, 'webhooks.state.failures.one', 'webhooks.state.failures.many'),
            tone: 'bg-muted text-orange-700 dark:text-amber-400',
        };
    }
    return {
        label: t('webhooks.state.active'),
        detail: null,
        tone: 'bg-emerald-500/10 text-emerald-700 dark:text-emerald-400',
    };
}

function EndpointMenu({ endpoint, actions, t }: LineProps): React.ReactElement {
    return (
        <DropdownMenu>
            <DropdownMenuTrigger asChild>
                <Button size="icon" variant="ghost" aria-label={t('webhooks.menu.label', { url: endpoint.url })}>
                    <IconDots className="h-4 w-4" />
                </Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent align="end">
                <DropdownMenuItem
                    onSelect={() => {
                        actions.test(endpoint);
                    }}
                >
                    {t('webhooks.menu.test')}
                </DropdownMenuItem>
                <DropdownMenuItem
                    onSelect={() => {
                        actions.edit(endpoint);
                    }}
                >
                    {t('webhooks.menu.edit')}
                </DropdownMenuItem>
                <DropdownMenuItem
                    onSelect={() => {
                        actions.rotate(endpoint);
                    }}
                >
                    {t('webhooks.menu.rotate')}
                </DropdownMenuItem>
                <DropdownMenuItem
                    onSelect={() => {
                        actions.toggle(endpoint);
                    }}
                >
                    {t(endpoint.status === 'active' ? 'webhooks.menu.disable' : 'webhooks.menu.enable')}
                </DropdownMenuItem>
                <DropdownMenuSeparator />
                <DropdownMenuItem
                    className="text-destructive focus:text-destructive"
                    onSelect={() => {
                        actions.remove(endpoint);
                    }}
                >
                    {t('webhooks.menu.delete')}
                </DropdownMenuItem>
            </DropdownMenuContent>
        </DropdownMenu>
    );
}

function EndpointLine({ endpoint, actions, t }: LineProps): React.ReactElement {
    const state = endpointState(endpoint, t);
    const events =
        endpoint.events.length === 1
            ? (endpoint.events[0] ?? '')
            : counted(t, endpoint.events.length, 'webhooks.endpoint.events.one', 'webhooks.endpoint.events.many');

    return (
        <li className="flex items-start gap-3 px-4 py-3 sm:items-center">
            <div className="min-w-0 flex-1">
                <p
                    className="line-clamp-2 font-mono text-sm break-all text-foreground sm:line-clamp-none sm:truncate sm:break-normal"
                    title={endpoint.url}
                >
                    {endpoint.url.replace(/^https?:\/\//, '')}
                </p>
                <p className="mt-0.5 truncate text-xs text-muted-foreground" title={endpoint.events.join(', ')}>
                    {endpoint.description ? `${endpoint.description} · ` : ''}
                    {events} · {t('webhooks.endpoint.secret', { prefix: endpoint.secret_prefix })}
                </p>
                <div className="mt-1.5 flex flex-wrap items-center gap-x-2 gap-y-1 sm:hidden">
                    <StatusPill label={state.label} tone={state.tone} />
                    {state.detail ? <span className="text-xs text-muted-foreground">{state.detail}</span> : null}
                </div>
            </div>
            <div className="hidden w-52 shrink-0 flex-col items-end gap-1 sm:flex">
                <StatusPill label={state.label} tone={state.tone} />
                {state.detail ? <p className="text-xs text-muted-foreground">{state.detail}</p> : null}
            </div>
            {endpoint.status === 'disabled' ? (
                <Button
                    size="sm"
                    variant="outline"
                    onClick={() => {
                        actions.toggle(endpoint);
                    }}
                >
                    {t('webhooks.menu.enable')}
                </Button>
            ) : null}
            <EndpointMenu endpoint={endpoint} actions={actions} t={t} />
        </li>
    );
}

export function EndpointList({
    endpoints,
    actions,
    t,
}: {
    endpoints: Endpoint[];
    actions: EndpointActions;
    t: Translate;
}): React.ReactElement {
    return (
        <ul className="divide-y divide-border">
            {endpoints.map((endpoint) => (
                <EndpointLine key={endpoint.id} endpoint={endpoint} actions={actions} t={t} />
            ))}
        </ul>
    );
}
