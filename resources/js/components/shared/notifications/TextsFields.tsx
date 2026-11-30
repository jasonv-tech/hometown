import type { ReactElement } from 'react';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { SMS_CONSENT } from './settings';

interface Props {
    phone: string;
    onPhone: (phone: string) => void;
    consent: boolean;
    onConsent: (consent: boolean) => void;
    errors: Record<string, string>;
}

/** The number to text and the carrier's consent, asked for only when texts are being turned on. */
export function TextsFields({ phone, onPhone, consent, onConsent, errors }: Props): ReactElement {
    return (
        <div className="mt-4 space-y-3">
            <div className="max-w-xs space-y-1.5">
                <Label htmlFor="notify-phone">Mobile number</Label>
                <Input
                    id="notify-phone"
                    type="tel"
                    inputMode="tel"
                    autoComplete="tel"
                    value={phone}
                    onChange={(e) => {
                        onPhone(e.target.value);
                    }}
                    placeholder="(601) 555-0143"
                    aria-invalid={errors['phone'] ? true : undefined}
                    aria-describedby={errors['phone'] ? 'notify-phone-error' : undefined}
                />
                {errors['phone'] ? (
                    <p id="notify-phone-error" role="alert" className="text-sm text-destructive">
                        {errors['phone']}
                    </p>
                ) : null}
            </div>
            <div className="flex items-start gap-3">
                <Checkbox
                    id="notify-consent"
                    checked={consent}
                    onCheckedChange={(v) => {
                        onConsent(v === true);
                    }}
                    className="mt-0.5"
                    aria-invalid={errors['sms_consent'] ? true : undefined}
                    aria-describedby={errors['sms_consent'] ? 'notify-consent-error' : undefined}
                />
                <Label htmlFor="notify-consent" className="text-xs leading-relaxed font-normal text-muted-foreground">
                    {SMS_CONSENT}{' '}
                    <a href="/terms-of-service" className="underline underline-offset-2 hover:text-foreground">
                        Terms
                    </a>{' '}
                    ·{' '}
                    <a href="/privacy-policy" className="underline underline-offset-2 hover:text-foreground">
                        Privacy
                    </a>
                </Label>
            </div>
            {errors['sms_consent'] ? (
                <p id="notify-consent-error" role="alert" className="text-sm text-destructive">
                    {errors['sms_consent']}
                </p>
            ) : null}
        </div>
    );
}
