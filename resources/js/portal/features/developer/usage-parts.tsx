import React from 'react';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { Translate } from '@/portal/copy/use-copy';
import { formatCount } from './format';
import { Segmented } from './segmented';
import type { KeyTotal } from './usage';

export interface Range {
    from: string;
    to: string;
}

const shift = (days: number): string => new Date(Date.now() - days * 86_400_000).toISOString().slice(0, 10);

const QUICK = [7, 30, 90] as const;

interface DateFieldProps {
    id: string;
    label: string;
    value: string;
    min?: string;
    max?: string;
    onChange: (value: string) => void;
}

/** One end of the range, its label for screen readers only: the row reads as "from - to". */
function DateField({ id, label, value, min, max, onChange }: DateFieldProps): React.ReactElement {
    return (
        <>
            <Label htmlFor={id} className="sr-only">
                {label}
            </Label>
            <Input
                id={id}
                type="date"
                value={value}
                {...(min === undefined ? {} : { min })}
                {...(max === undefined ? {} : { max })}
                onChange={(e) => {
                    onChange(e.target.value);
                }}
                className="h-9 w-40 tabular-nums"
            />
        </>
    );
}

/** Three quick ranges, the one in use marked, and the two dates for any other: one row, every control 36 px tall. */
export function RangeFields({
    range,
    onChange,
    t,
}: {
    range: Range;
    onChange: (range: Range) => void;
    t: Translate;
}): React.ReactElement {
    const today = shift(0);
    const quick = QUICK.find((days) => range.to === today && range.from === shift(days - 1)) ?? null;
    return (
        <>
            <Segmented
                label={t('usage.quickRanges')}
                value={quick === null ? null : String(quick)}
                onChange={(days) => {
                    onChange({ from: shift(Number(days) - 1), to: today });
                }}
                options={QUICK.map((days) => ({ value: String(days), label: t('usage.lastDays', { days }) }))}
            />
            <div className="flex items-center gap-2">
                <DateField
                    id="usage-from"
                    label={t('usage.from')}
                    value={range.from}
                    max={range.to}
                    onChange={(from) => {
                        onChange({ ...range, from });
                    }}
                />
                <span className="text-sm text-muted-foreground" aria-hidden>
                    –
                </span>
                <DateField
                    id="usage-to"
                    label={t('usage.to')}
                    value={range.to}
                    min={range.from}
                    onChange={(to) => {
                        onChange({ ...range, to });
                    }}
                />
            </div>
        </>
    );
}

/** Calls, errors and credits of each key over the range. */
export function KeyTotalsCard({
    keys,
    t,
    locale,
}: {
    keys: KeyTotal[];
    t: Translate;
    locale: string;
}): React.ReactElement {
    return (
        <Card>
            <CardHeader>
                <CardTitle className="text-base">{t('usage.byKey')}</CardTitle>
            </CardHeader>
            <CardContent className="p-0">
                <table className="w-full text-sm">
                    <thead>
                        <tr className="border-b border-border text-left text-xs font-medium tracking-wide text-muted-foreground uppercase">
                            <th className="px-4 py-2.5 font-medium">{t('usage.key')}</th>
                            <th className="px-4 py-2.5 text-right font-medium">{t('usage.requests')}</th>
                            <th className="px-4 py-2.5 text-right font-medium">{t('usage.errors')}</th>
                            <th className="px-4 py-2.5 text-right font-medium">{t('requests.credits')}</th>
                        </tr>
                    </thead>
                    <tbody>
                        {keys.map((k) => (
                            <tr key={k.key} className="border-b border-border last:border-0">
                                <td className="px-4 py-2.5 text-foreground">{k.name}</td>
                                <td className="px-4 py-2.5 text-right tabular-nums">
                                    {formatCount(k.requests, locale)}
                                </td>
                                <td className="px-4 py-2.5 text-right tabular-nums">{formatCount(k.errors, locale)}</td>
                                <td className="px-4 py-2.5 text-right tabular-nums">
                                    {formatCount(k.credits, locale)}
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </CardContent>
        </Card>
    );
}
