import React from 'react';
import type { Translate } from '@/portal/copy/use-copy';
import { stepsOf, summaryOf, type Answer, type AnswerStatus } from './playground';

const TONE: Record<AnswerStatus, string> = {
    priced: 'success',
    needs_detail: 'warning',
    unsupported: 'neutral',
    unclear: 'neutral',
    processing: 'neutral',
    failed: 'danger',
};

const money = (cents: number, currency: string, locale: string): string =>
    new Intl.NumberFormat(locale, { style: 'currency', currency, currencyDisplay: 'code' }).format(cents / 100);

/** The estimate first (its status, its price range, the question it asks), then its breakdown, then the full answer. */
export function PlaygroundAnswer({
    answer,
    t,
    locale,
}: {
    answer: Answer;
    t: Translate;
    locale: string;
}): React.ReactElement {
    const steps = stepsOf(answer.body);
    const summary = summaryOf(answer.body);

    return (
        <div className="space-y-4" aria-live="polite">
            <div className="flex flex-wrap items-center gap-2 text-sm">
                <span
                    className={
                        answer.status >= 400 ? 'font-semibold text-destructive' : 'font-semibold text-foreground'
                    }
                >
                    {answer.status}
                </span>
                {summary.status === null ? null : (
                    <span className="badge-soft" data-tone={TONE[summary.status]}>
                        {t(`playground.status.${summary.status}`)}
                    </span>
                )}
            </div>
            {summary.price === null ? null : (
                <div>
                    <p className="text-xs font-medium tracking-wide text-muted-foreground uppercase">
                        {t('playground.price')}
                    </p>
                    <p className="mt-1 text-2xl font-semibold text-foreground tabular-nums">
                        {money(summary.price.min, summary.price.currency, locale)} –{' '}
                        {money(summary.price.max, summary.price.currency, locale)}
                    </p>
                </div>
            )}
            {summary.question === null ? null : (
                <p className="rounded-md border border-border bg-muted px-3 py-2 text-sm text-foreground">
                    {summary.question}
                </p>
            )}
            {steps.length === 0 ? null : (
                <ol className="space-y-1.5 rounded-md border border-border p-3 text-sm">
                    {steps.map((step, i) => (
                        <li key={`${String(i)}-${step}`} className="text-foreground">
                            {step}
                        </li>
                    ))}
                </ol>
            )}
            <p className="flex flex-wrap gap-x-3 gap-y-1 font-mono text-xs text-muted-foreground">
                {Object.entries(answer.headers).map(([name, value]) => (
                    <span key={name}>
                        {name}: {value}
                    </span>
                ))}
            </p>
            <details>
                <summary className="cursor-pointer text-sm font-medium text-foreground">{t('playground.raw')}</summary>
                <pre className="mt-2 max-h-96 overflow-auto rounded-md bg-muted px-3 py-2.5 text-xs leading-relaxed text-foreground">
                    {JSON.stringify(answer.body, null, 2)}
                </pre>
            </details>
        </div>
    );
}
