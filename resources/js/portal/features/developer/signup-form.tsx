import React from 'react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { Json } from '@/components/security/usePasswordConfirm';
import type { Language, Translate } from '@/portal/copy/use-copy';
import type { Region } from './playground';
import { ChoiceField } from './choice-field';
import { TermsConsent, type LegalLinks } from './terms-consent';

type Field = 'name' | 'region' | 'locale' | 'billing_email' | 'legal_name' | 'tax_id';
export type SignupValues = Record<Field, string>;
export type SignupErrors = Partial<Record<Field | 'accept_terms', string>>;

const LOCALES = ['en-US', 'en-GB', 'es-MX', 'es-ES'] as const;

/** Laravel's 422: the first message of each field. */
export function fieldErrors(data: Json): SignupErrors {
    const errors = data['errors'];
    if (typeof errors !== 'object' || errors === null) return {};
    return Object.fromEntries(
        Object.entries(errors).map(([field, messages]) => [
            field,
            Array.isArray(messages) ? String(messages[0]) : String(messages),
        ]),
    );
}

function Text({
    id,
    label,
    form,
    errors,
    onChange,
    type = 'text',
    help,
}: {
    id: Field;
    label: string;
    form: SignupValues;
    errors: SignupErrors;
    onChange: (form: SignupValues) => void;
    type?: string;
    help?: string;
}): React.ReactElement {
    const error = errors[id];
    return (
        <div className="space-y-1.5">
            <Label htmlFor={`signup-${id}`}>{label}</Label>
            <Input
                id={`signup-${id}`}
                type={type}
                value={form[id]}
                aria-invalid={error !== undefined}
                aria-describedby={error === undefined ? undefined : `signup-${id}-error`}
                onChange={(e) => {
                    onChange({ ...form, [id]: e.target.value });
                }}
            />
            {help === undefined ? null : <p className="text-xs text-muted-foreground">{help}</p>}
            {error === undefined ? null : (
                <p id={`signup-${id}-error`} className="text-sm text-destructive">
                    {error}
                </p>
            )}
        </div>
    );
}

interface Terms {
    language: Language;
    links: LegalLinks;
    accepted: boolean;
    onChange: (accepted: boolean) => void;
    privacyMx: boolean;
}

/** The box for the terms and the button, which waits for both a name and the box. */
function ConsentAndSubmit({
    t,
    terms,
    errors,
    form,
    busy,
}: {
    t: Translate;
    terms: Terms;
    errors: SignupErrors;
    form: SignupValues;
    busy: boolean;
}): React.ReactElement {
    return (
        <>
            <TermsConsent
                t={t}
                language={terms.language}
                links={terms.links}
                checked={terms.accepted}
                error={errors.accept_terms}
                onChange={terms.onChange}
                privacyMx={terms.privacyMx}
            />
            <Button type="submit" loading={busy} disabled={form.name.trim() === '' || !terms.accepted}>
                {t('signup.submit')}
            </Button>
        </>
    );
}

/** Region and the language of its estimates, which follows the region until it is chosen by hand. */
function RegionAndLanguage({
    t,
    regions,
    form,
    errors,
    onChange,
}: {
    t: Translate;
    regions: Region[];
    form: SignupValues;
    errors: SignupErrors;
    onChange: (form: SignupValues) => void;
}): React.ReactElement {
    return (
        <div className="grid gap-4 sm:grid-cols-2">
            <ChoiceField
                id="signup-region"
                label={t('signup.region')}
                value={form.region}
                error={errors.region}
                options={regions.map((r) => ({
                    value: r.code,
                    label: t('signup.regionOption', { name: r.name, currency: r.currency }),
                }))}
                onChange={(region) => {
                    const own = regions.find((r) => r.code === form.region)?.default_locale;
                    const next = regions.find((r) => r.code === region)?.default_locale;
                    onChange({
                        ...form,
                        region,
                        locale: form.locale === own && next !== undefined ? next : form.locale,
                    });
                }}
            />
            <ChoiceField
                id="signup-locale"
                label={t('signup.locale')}
                value={form.locale}
                error={errors.locale}
                options={LOCALES.map((l) => ({ value: l, label: t(`locale.${l}`) }))}
                onChange={(locale) => {
                    onChange({ ...form, locale });
                }}
            />
        </div>
    );
}

/** The account's name, region, language and billing details. */
export function SignupForm({
    t,
    regions,
    form,
    errors,
    busy,
    onChange,
    onSubmit,
    terms,
}: {
    t: Translate;
    regions: Region[];
    form: SignupValues;
    errors: SignupErrors;
    busy: boolean;
    onChange: (form: SignupValues) => void;
    onSubmit: () => void;
    terms: Terms;
}): React.ReactElement {
    return (
        <form
            className="space-y-4"
            onSubmit={(e) => {
                e.preventDefault();
                onSubmit();
            }}
        >
            <Text
                id="name"
                label={t('signup.name')}
                form={form}
                errors={errors}
                onChange={onChange}
                help={t('signup.nameHelp')}
            />
            <RegionAndLanguage t={t} regions={regions} form={form} errors={errors} onChange={onChange} />
            <Text
                id="billing_email"
                type="email"
                label={t('signup.billingEmail')}
                form={form}
                errors={errors}
                onChange={onChange}
            />
            <div className="grid gap-4 sm:grid-cols-2">
                <Text id="legal_name" label={t('signup.legalName')} form={form} errors={errors} onChange={onChange} />
                <Text id="tax_id" label={t('signup.taxId')} form={form} errors={errors} onChange={onChange} />
            </div>
            <ConsentAndSubmit t={t} terms={terms} errors={errors} form={form} busy={busy} />
        </form>
    );
}
