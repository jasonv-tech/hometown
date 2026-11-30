import type { ReactElement } from 'react';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import { maskPhone } from '@/lib/phone';
import type { CompanyFields, SetField } from './companyFields';
import { TextField } from './TextField';

/** What every invoice shows about the business; all of it optional. */
export function BillingCard({ form, set }: { form: CompanyFields; set: SetField }): ReactElement {
    return (
        <Card>
            <CardHeader>
                <CardTitle className="text-base font-semibold">Billing &amp; fiscal info</CardTitle>
                <CardDescription>
                    Shown on every invoice you send. All fields are optional, so fill in the ones that apply.
                </CardDescription>
            </CardHeader>
            <CardContent className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div className="sm:col-span-2">
                    <TextField
                        id="business-address"
                        label="Business address"
                        value={form.business_address}
                        onValue={(v) => {
                            set('business_address', v);
                        }}
                        placeholder="123 Main St, Shawnee, OK 74801"
                        maxLength={255}
                    />
                </div>
                <TextField
                    id="tax-id"
                    label="Tax ID / EIN"
                    value={form.tax_id}
                    onValue={(v) => {
                        set('tax_id', v);
                    }}
                    placeholder="12-3456789"
                    maxLength={64}
                />
                <TextField
                    id="biz-phone"
                    label="Business phone"
                    type="tel"
                    value={form.business_phone}
                    onValue={(v) => {
                        set('business_phone', maskPhone(v, form.business_phone));
                    }}
                    placeholder="(555) 123-4567"
                />
                <TextField
                    id="biz-email"
                    label="Business email"
                    type="email"
                    value={form.business_email}
                    onValue={(v) => {
                        set('business_email', v);
                    }}
                    placeholder="billing@yourcompany.com"
                />
                <TextField
                    id="biz-web"
                    label="Website"
                    value={form.website}
                    onValue={(v) => {
                        set('website', v);
                    }}
                    placeholder="yourcompany.com"
                />
                <div className="space-y-1.5 sm:col-span-2">
                    <Label htmlFor="invoice-footer">Invoice footer / payment terms</Label>
                    <textarea
                        id="invoice-footer"
                        rows={3}
                        value={form.invoice_footer}
                        onChange={(e) => {
                            set('invoice_footer', e.target.value);
                        }}
                        placeholder="Payment due within 14 days. Thanks for your business."
                        className="w-full resize-y rounded-lg border border-border bg-background px-3 py-2 text-sm outline-none placeholder:text-muted-foreground focus-visible:ring-2 focus-visible:ring-ring/50"
                    />
                    <p className="text-xs text-muted-foreground">Shown at the bottom of every PDF invoice.</p>
                </div>
            </CardContent>
        </Card>
    );
}
