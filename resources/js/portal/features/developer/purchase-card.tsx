import React, { useState } from 'react';
import { toast } from 'sonner';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { firstError, sendJson, type Run } from '@/components/security/usePasswordConfirm';
import type { Translate } from '@/portal/copy/use-copy';
import { formatCount } from './format';
import { Catalog, openStripe } from './purchase-catalog';
import type { ProfileField, Purchase } from './purchase';

const FIELDS: ProfileField[] = ['legal_name', 'tax_id', 'line1', 'line2', 'city', 'region', 'postal_code', 'country'];

type Setter = (field: string) => (e: React.ChangeEvent<HTMLInputElement | HTMLSelectElement>) => void;

/** The monthly cap and the automatic top-up, saved with the profile. */
function CapFields({
    form,
    set,
    packs,
    t,
    locale,
}: {
    form: Record<string, string>;
    set: Setter;
    packs: Purchase['packs'];
    t: Translate;
    locale: string;
}): React.ReactElement {
    return (
        <>
            <div>
                <Label htmlFor="billing-cap">{t('purchase.field.monthly_cap')}</Label>
                <Input
                    id="billing-cap"
                    className="mt-1.5"
                    inputMode="numeric"
                    value={form['monthly_cap'] ?? ''}
                    onChange={set('monthly_cap')}
                    placeholder={t('purchase.noCap')}
                />
            </div>
            <div className="grid grid-cols-2 gap-2">
                <div>
                    <Label htmlFor="billing-threshold">{t('purchase.field.auto_topup_threshold')}</Label>
                    <Input
                        id="billing-threshold"
                        className="mt-1.5"
                        inputMode="numeric"
                        value={form['auto_topup_threshold'] ?? ''}
                        onChange={set('auto_topup_threshold')}
                    />
                </div>
                <div>
                    <Label htmlFor="billing-pack">{t('purchase.field.auto_topup_pack')}</Label>
                    <select
                        id="billing-pack"
                        className="mt-1.5 h-9 w-full rounded-md border border-input bg-background px-2 text-sm"
                        value={form['auto_topup_pack'] ?? ''}
                        onChange={set('auto_topup_pack')}
                    >
                        <option value="">{t('purchase.off')}</option>
                        {packs.map((p) => (
                            <option key={p.name} value={p.name}>
                                {t('purchase.pack', { credits: formatCount(p.credits, locale) })}
                            </option>
                        ))}
                    </select>
                </div>
            </div>
        </>
    );
}

function ProfileForm({
    purchase,
    run,
    t,
    locale,
    onSaved,
}: {
    purchase: Purchase;
    run: Run;
    t: Translate;
    locale: string;
    onSaved: (next: Purchase) => void;
}): React.ReactElement {
    const [form, setForm] = useState<Record<string, string>>({
        ...purchase.profile,
        monthly_cap: purchase.monthly_cap === null ? '' : String(purchase.monthly_cap),
        auto_topup_threshold: purchase.auto_topup.threshold === null ? '' : String(purchase.auto_topup.threshold),
        auto_topup_pack: purchase.auto_topup.pack ?? '',
    });
    const [busy, setBusy] = useState(false);
    const set =
        (field: string) =>
        (e: React.ChangeEvent<HTMLInputElement | HTMLSelectElement>): void => {
            setForm((f) => ({ ...f, [field]: e.target.value }));
        };
    const number = (value: string | undefined): number | null =>
        value === undefined || value.trim() === '' ? null : Number(value);

    const save = async (e: React.FormEvent): Promise<void> => {
        e.preventDefault();
        setBusy(true);
        const result = await run(() =>
            sendJson('/portal/api/developer/billing/profile', 'PUT', {
                ...Object.fromEntries(FIELDS.map((f) => [f, form[f] ?? ''])),
                monthly_cap: number(form['monthly_cap']),
                auto_topup_threshold: number(form['auto_topup_threshold']),
                auto_topup_pack: form['auto_topup_pack'] === '' ? null : form['auto_topup_pack'],
            }),
        );
        setBusy(false);
        if (result === null) return;
        if (!result.ok) {
            toast.error(firstError(result.data));
            return;
        }
        onSaved(result.data as unknown as Purchase);
        toast.success(t('purchase.saved'));
    };

    return (
        <form onSubmit={(e) => void save(e)} className="grid gap-4 sm:grid-cols-2">
            {FIELDS.map((field) => (
                <div key={field} className={field === 'legal_name' || field === 'line1' ? 'sm:col-span-2' : undefined}>
                    <Label htmlFor={`billing-${field}`}>{t(`purchase.field.${field}`)}</Label>
                    <Input
                        id={`billing-${field}`}
                        className="mt-1.5"
                        value={form[field] ?? ''}
                        onChange={set(field)}
                        maxLength={field === 'country' ? 2 : 120}
                    />
                </div>
            ))}
            <CapFields form={form} set={set} packs={purchase.packs} t={t} locale={locale} />
            <div className="sm:col-span-2">
                <Button type="submit" disabled={busy}>
                    {t('purchase.save')}
                </Button>
            </div>
        </form>
    );
}

/** Buying from the dashboard: the catalog, the card, the invoices, and the profile the tax needs. */
export function PurchaseCard({
    initial,
    run,
    t,
    locale,
}: {
    initial: Purchase;
    run: Run;
    t: Translate;
    locale: string;
}): React.ReactElement {
    const [purchase, setPurchase] = useState(initial);
    if (!purchase.ready) {
        return (
            <Card className="mb-6">
                <CardHeader>
                    <CardTitle className="text-base">{t('purchase.title')}</CardTitle>
                    <CardDescription>{t('purchase.notReady')}</CardDescription>
                </CardHeader>
            </Card>
        );
    }
    return (
        <Card className="mb-6">
            <CardHeader className="flex flex-row flex-wrap items-start justify-between gap-3">
                <div>
                    <CardTitle className="text-base">{t('purchase.title')}</CardTitle>
                    <CardDescription>
                        {purchase.card_on_file ? t('purchase.cardOnFile') : t('purchase.noCard')}
                    </CardDescription>
                </div>
                <div className="flex gap-2">
                    <Button
                        size="sm"
                        variant="outline"
                        onClick={() => void openStripe(run, '/portal/api/developer/billing/card')}
                    >
                        {purchase.card_on_file ? t('purchase.changeCard') : t('purchase.addCard')}
                    </Button>
                    {purchase.card_on_file ? (
                        <Button
                            size="sm"
                            variant="ghost"
                            onClick={() => void openStripe(run, '/portal/api/developer/billing/invoices')}
                        >
                            {t('purchase.invoices')}
                        </Button>
                    ) : null}
                </div>
            </CardHeader>
            <CardContent className="space-y-6">
                {purchase.missing.length > 0 ? (
                    <p className="rounded-md bg-muted px-3 py-2 text-sm text-muted-foreground">
                        {t('purchase.missing', {
                            fields: purchase.missing.map((f) => t(`purchase.need.${f}`)).join(', '),
                        })}
                    </p>
                ) : null}
                <Catalog purchase={purchase} run={run} t={t} locale={locale} />
                <div>
                    <h3 className="mb-1 text-sm font-medium">{t('purchase.profile')}</h3>
                    <p className="mb-4 text-sm text-muted-foreground">{t('purchase.profileBody')}</p>
                    <ProfileForm purchase={purchase} run={run} t={t} locale={locale} onSaved={setPurchase} />
                </div>
            </CardContent>
        </Card>
    );
}
