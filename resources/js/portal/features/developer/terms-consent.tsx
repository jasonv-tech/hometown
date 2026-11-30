import React, { useState } from 'react';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { firstError, sendJson, text, type Json } from '@/components/security/usePasswordConfirm';
import type { Language, Translate } from '@/portal/copy/use-copy';
import { useJson } from './use-json';

/** The API Terms and the Data Processing Agreement: the box an owner ticks, and the notice while they are pending. */

export interface LegalLinks {
    terms: string;
    dpa: string;
}

interface LegalState {
    version: string;
    accepted: boolean;
    graceEndsAt: string;
    links: LegalLinks;
    privacyMx: boolean;
}

const readState = (body: Json): LegalState => {
    const links = (body['links'] ?? {}) as Json;
    return {
        version: text(body['version']) ?? '',
        accepted: body['accepted'] === true,
        graceEndsAt: text(body['grace_ends_at']) ?? '',
        links: { terms: text(links['terms']) ?? '/legal/api-terms', dpa: text(links['dpa']) ?? '/legal/dpa' },
        privacyMx: body['privacy_mx'] === true,
    };
};

/** The Spanish texts live under /es; the subprocessors list and the notice for Mexico have one version each. */
const inLanguage = (url: string, language: Language): string => (language === 'es' ? `${url}/es` : url);

export function TermsConsent({
    t,
    language,
    links,
    checked,
    error,
    onChange,
    privacyMx,
}: {
    t: Translate;
    language: Language;
    links: LegalLinks;
    checked: boolean;
    error?: string | undefined;
    onChange: (checked: boolean) => void;
    privacyMx: boolean;
}): React.ReactElement {
    return (
        <div className="space-y-1.5">
            <div className="flex items-start gap-2">
                <Checkbox
                    id="accept-terms"
                    checked={checked}
                    aria-invalid={error !== undefined}
                    onCheckedChange={(value) => {
                        onChange(value === true);
                    }}
                    className="mt-0.5"
                />
                <label htmlFor="accept-terms" className="text-sm leading-snug">
                    {t('terms.before')}{' '}
                    <a href={inLanguage(links.terms, language)} target="_blank" rel="noreferrer" className="underline">
                        {t('terms.termsLink')}
                    </a>{' '}
                    {t('terms.between')}{' '}
                    <a href={inLanguage(links.dpa, language)} target="_blank" rel="noreferrer" className="underline">
                        {t('terms.dpaLink')}
                    </a>
                    {t('terms.after')}
                </label>
            </div>
            {privacyMx ? (
                <p className="pl-6 text-xs text-muted-foreground">
                    <a href="/legal/privacidad-mx" target="_blank" rel="noreferrer" className="underline">
                        {t('terms.privacyMx')}
                    </a>
                </p>
            ) : null}
            {error === undefined ? null : <p className="text-sm text-destructive">{error}</p>}
        </div>
    );
}

/** Shown on every developer page while the account has not accepted the version in force. */
export function TermsBanner({ t, language }: { t: Translate; language: Language }): React.ReactElement | null {
    const { data } = useJson('/portal/api/developer/legal/current', readState);
    const [checked, setChecked] = useState(false);
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState<string | undefined>(undefined);
    const [done, setDone] = useState(false);
    if (data === null || data.accepted || done) return null;

    const accept = async (): Promise<void> => {
        setBusy(true);
        const result = await sendJson('/portal/api/developer/legal/accept', 'POST', { accept: checked });
        setBusy(false);
        if (result.ok) setDone(true);
        else setError(firstError(result.data));
    };
    const until =
        data.graceEndsAt === ''
            ? ''
            : new Date(data.graceEndsAt).toLocaleDateString(language === 'es' ? 'es-MX' : 'en-US', {
                  dateStyle: 'long',
                  timeZone: 'UTC',
              });

    return (
        <section role="status" className="mb-4 space-y-3 rounded-md border border-border bg-muted px-4 py-3">
            <div>
                <p className="text-sm font-medium text-foreground">
                    {t('terms.bannerTitle', { version: data.version })}
                </p>
                <p className="text-sm text-muted-foreground">{t('terms.bannerBody', { date: until })}</p>
            </div>
            <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <TermsConsent
                    t={t}
                    language={language}
                    links={data.links}
                    checked={checked}
                    error={error}
                    onChange={setChecked}
                    privacyMx={data.privacyMx}
                />
                <Button size="sm" loading={busy} disabled={!checked} onClick={() => void accept()}>
                    {t('terms.acceptButton')}
                </Button>
            </div>
        </section>
    );
}
