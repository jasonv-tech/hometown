import React, { useState } from 'react';
import { toast } from 'sonner';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { IconTrash } from '@/components/icons';
import { firstError, sendJson, type Run } from '@/components/security/usePasswordConfirm';
import { formatCurrency } from '@/lib/formatters';
import type { Translate } from '@/portal/copy/use-copy';
import { formatCount } from './format';
import { TaskRateForm } from './task-rate-form';
import type { TaskRate } from './task-rates';

function hours(rate: TaskRate, t: Translate): string {
    const parts = [
        rate.setup_hours === null ? null : t('billing.rates.setup', { hours: rate.setup_hours }),
        rate.hours_per_unit === null
            ? null
            : t('billing.rates.perUnit', {
                  hours: rate.hours_per_unit,
                  unit: (rate.task?.unit ?? '').replaceAll('_', ' '),
              }),
        rate.min_hours === null ? null : t('billing.rates.min', { hours: rate.min_hours }),
    ].filter((p): p is string => p !== null);
    return parts.length === 0 ? t('billing.rates.hometownHours') : parts.join(' · ');
}

interface Money {
    currency: string;
    locale: string;
}

function RateList({
    rates,
    t,
    money,
    onRemove,
}: {
    rates: TaskRate[];
    t: Translate;
    money: Money;
    onRemove: (rate: TaskRate) => void;
}): React.ReactElement {
    return (
        <ul className="divide-y divide-border rounded-md border border-border">
            {rates.map((rate) => (
                <li
                    key={`${rate.environment}-${rate.task?.slug ?? ''}`}
                    className="flex items-center justify-between gap-3 px-3 py-2.5 text-sm"
                >
                    <div className="min-w-0">
                        <div className="truncate font-mono text-xs text-foreground">{rate.task?.slug}</div>
                        <div className="text-xs text-muted-foreground">
                            {t(`env.${rate.environment}`)} ·{' '}
                            {rate.hourly_rate === null
                                ? t('billing.rates.hometownRate')
                                : t('billing.rates.perHour', {
                                      rate: formatCurrency(rate.hourly_rate, money.currency, money.locale),
                                  })}{' '}
                            · {hours(rate, t)}
                        </div>
                    </div>
                    <Button
                        size="sm"
                        variant="ghost"
                        aria-label={t('billing.rates.remove')}
                        onClick={() => {
                            onRemove(rate);
                        }}
                    >
                        <IconTrash className="h-4 w-4" />
                    </Button>
                </li>
            ))}
        </ul>
    );
}

/** The account's own rates and hours, with the form that adds or changes one. */
export function RatesCard({
    run,
    t,
    money,
    initial,
    cap,
    accountRate,
}: {
    run: Run;
    t: Translate;
    money: Money;
    initial: TaskRate[];
    cap: number;
    accountRate: number | null;
}): React.ReactElement {
    const [rates, setRates] = useState(initial);
    const remove = async (rate: TaskRate): Promise<void> => {
        const result = await run(() =>
            sendJson(
                `/portal/api/developer/task-rates/${rate.environment}/${encodeURIComponent(rate.task?.slug ?? '')}`,
                'DELETE',
            ),
        );
        if (result === null) return;
        if (result.ok) setRates(result.data['taskRates'] as TaskRate[]);
        else toast.error(firstError(result.data));
    };

    return (
        <Card>
            <CardHeader>
                <CardTitle className="text-base">{t('billing.rates.title')}</CardTitle>
            </CardHeader>
            <CardContent className="space-y-6">
                <p className="text-sm text-muted-foreground">
                    {t('billing.rates.body', { cap: formatCount(cap, money.locale) })}{' '}
                    {accountRate === null
                        ? null
                        : t('billing.rates.account', {
                              rate: formatCurrency(accountRate, money.currency, money.locale),
                          })}
                </p>
                {rates.length === 0 ? null : (
                    <RateList rates={rates} t={t} money={money} onRemove={(rate) => void remove(rate)} />
                )}
                <TaskRateForm
                    run={run}
                    t={t}
                    onSaved={(rows) => {
                        setRates(rows);
                        toast.success(t('billing.rates.saved'));
                    }}
                />
            </CardContent>
        </Card>
    );
}
