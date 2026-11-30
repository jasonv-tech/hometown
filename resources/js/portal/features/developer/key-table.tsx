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
import { formatDay } from './format';
import { keyState, type Key, type KeyChange } from './keys';

/** One row per key with what can be done to it; a revoked key only shows what it was. */
export function KeyTable({
    keys,
    t,
    locale,
    onChange,
    onAddresses,
}: {
    keys: Key[];
    t: Translate;
    locale: string;
    onChange: (key: Key, change: KeyChange) => void;
    onAddresses: (key: Key) => void;
}): React.ReactElement {
    return (
        <div className="overflow-x-auto">
            <table className="w-full text-sm">
                <thead>
                    <tr className="border-b border-border text-left text-xs font-medium tracking-wide text-muted-foreground uppercase">
                        <th className="px-4 py-2.5 font-medium">{t('keys.col.name')}</th>
                        <th className="hidden px-4 py-2.5 font-medium sm:table-cell">{t('keys.col.key')}</th>
                        <th className="hidden px-4 py-2.5 font-medium md:table-cell">{t('keys.col.addresses')}</th>
                        <th className="hidden px-4 py-2.5 font-medium sm:table-cell">{t('keys.col.used')}</th>
                        <th className="px-4 py-2.5 font-medium">{t('keys.col.state')}</th>
                        <th className="px-4 py-2.5">
                            <span className="sr-only">{t('keys.col.actions')}</span>
                        </th>
                    </tr>
                </thead>
                <tbody>
                    {keys.map((k) => (
                        <tr key={k.id} className="border-b border-border last:border-0">
                            <td className="px-4 py-3">
                                <div className="font-medium text-foreground">{k.name}</div>
                                <div className="text-xs text-muted-foreground">{t(`env.${k.environment}`)}</div>
                            </td>
                            <td className="hidden px-4 py-3 font-mono text-xs text-muted-foreground sm:table-cell">
                                {k.prefix}…
                            </td>
                            <td className="hidden px-4 py-3 text-xs text-muted-foreground md:table-cell">
                                {k.cidrs.length > 0 ? k.cidrs.join(', ') : t('keys.anywhere')}
                            </td>
                            <td className="hidden px-4 py-3 text-xs text-muted-foreground sm:table-cell">
                                {k.last_used_at === null ? t('keys.never') : formatDay(k.last_used_at, locale)}
                            </td>
                            <td className="px-4 py-3">
                                <span className="badge-soft" data-tone={keyState(k, t).tone}>
                                    {keyState(k, t).label}
                                </span>
                            </td>
                            <td className="px-4 py-3">
                                {k.revoked_at === null ? (
                                    <KeyActions k={k} t={t} onChange={onChange} onAddresses={onAddresses} />
                                ) : null}
                            </td>
                        </tr>
                    ))}
                </tbody>
            </table>
        </div>
    );
}

function KeyActions({
    k,
    t,
    onChange,
    onAddresses,
}: {
    k: Key;
    t: Translate;
    onChange: (key: Key, change: KeyChange) => void;
    onAddresses: (key: Key) => void;
}): React.ReactElement {
    return (
        <div className="flex justify-end">
            <DropdownMenu>
                <DropdownMenuTrigger asChild>
                    <Button size="icon" variant="ghost" aria-label={t('keys.actionsFor', { name: k.name })}>
                        <IconDots className="h-4 w-4" />
                    </Button>
                </DropdownMenuTrigger>
                <DropdownMenuContent align="end">
                    <DropdownMenuItem
                        onSelect={() => {
                            onChange(k, k.paused_at === null ? 'pause' : 'resume');
                        }}
                    >
                        {k.paused_at === null ? t('keys.pause') : t('keys.resume')}
                    </DropdownMenuItem>
                    <DropdownMenuItem
                        onSelect={() => {
                            onAddresses(k);
                        }}
                    >
                        {t('keys.addresses')}
                    </DropdownMenuItem>
                    {k.expires_at === null ? (
                        <DropdownMenuItem
                            onSelect={() => {
                                onChange(k, 'rotate');
                            }}
                        >
                            {t('keys.rotate')}
                        </DropdownMenuItem>
                    ) : null}
                    <DropdownMenuSeparator />
                    <DropdownMenuItem
                        className="text-destructive focus:text-destructive"
                        onSelect={() => {
                            onChange(k, 'revoke');
                        }}
                    >
                        {t('keys.revoke')}
                    </DropdownMenuItem>
                </DropdownMenuContent>
            </DropdownMenu>
        </div>
    );
}
