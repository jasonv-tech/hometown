import React, { useState } from 'react';
import { Card, CardContent } from '@/components/ui/card';
import { SecretDialog } from '@/components/developer/SecretDialog';
import { sendJson } from '@/components/security/usePasswordConfirm';
import { languageOf, translator } from '@/portal/copy/use-copy';
import { DeveloperPage } from '@/portal/features/developer/developer-page';
import type { Region } from '@/portal/features/developer/playground';
import type { LegalLinks } from '@/portal/features/developer/terms-consent';
import { fieldErrors, SignupForm, type SignupErrors, type SignupValues } from '@/portal/features/developer/signup-form';
import type { PortalBase } from '@/portal/features/developer/types';

/** Opening an API account: its name, region, language and billing details, then a first test key. */

interface Props extends PortalBase {
    regions: (Region & { country_code: string })[];
    email: string | null;
    legal: { version: string; links: LegalLinks };
    /** community when the open edition's link opened the page. */
    origin?: 'portal' | 'community';
}

export default function DeveloperSignup({ user, regions, email, legal, origin = 'portal' }: Props): React.ReactElement {
    const language = languageOf(user?.language);
    const t = translator(language);
    const first = regions[0];
    const [form, setForm] = useState<SignupValues>({
        name: '',
        region: first?.code ?? '',
        locale: first?.default_locale ?? 'en-US',
        billing_email: email ?? '',
        legal_name: '',
        tax_id: '',
    });
    const [errors, setErrors] = useState<SignupErrors>({});
    const [accepted, setAccepted] = useState(false);
    const [busy, setBusy] = useState(false);
    const [secret, setSecret] = useState<string | null>(null);

    const submit = async (): Promise<void> => {
        setBusy(true);
        const result = await sendJson('/portal/api/developer/signup', 'POST', {
            ...form,
            accept_terms: accepted,
            origin,
        });
        setBusy(false);
        if (!result.ok) {
            setErrors(fieldErrors(result.data));
            return;
        }
        // The account exists now: a reload lands on its dashboard, never on a second signup form.
        window.history.replaceState(null, '', '/portal/developer');
        setSecret(String(result.data['secret']));
    };

    return (
        <DeveloperPage
            user={user}
            t={t}
            page="developer-signup"
            title={t('signup.title')}
            subtitle={t('signup.subtitle')}
        >
            <Card className="max-w-2xl">
                <CardContent className="pt-6">
                    <SignupForm
                        t={t}
                        regions={regions}
                        form={form}
                        errors={errors}
                        busy={busy}
                        onChange={setForm}
                        onSubmit={() => void submit()}
                        terms={{
                            language,
                            links: legal.links,
                            accepted,
                            onChange: setAccepted,
                            privacyMx: regions.find((r) => r.code === form.region)?.country_code === 'MX',
                        }}
                    />
                </CardContent>
            </Card>
            <SecretDialog
                secret={secret}
                title={t('signup.secretTitle')}
                description={t('keys.secretBody')}
                labels={{ copy: t('secret.copy'), copied: t('secret.copied'), done: t('secret.done') }}
                onClose={() => {
                    window.location.assign('/portal/developer');
                }}
            />
        </DeveloperPage>
    );
}
