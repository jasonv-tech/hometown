import { useRef, useState, type FormEvent, type ReactElement, type RefObject } from 'react';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { useFocusFromLink } from '@/hooks/useFocusFromLink';
import { BillingCard } from './BillingCard';
import { BrandingCard } from './BrandingCard';
import { fieldsOf, payloadOf, type CompanyFields, type SetField } from './companyFields';
import { postJson } from './requests';
import { SpecialtyPicker } from './SpecialtyPicker';
import { TextField } from './TextField';
import type { Company, Specialty } from './types';

function BasicsCard({
    isNew,
    form,
    set,
    nameRef,
    areaRef,
}: {
    isNew: boolean;
    form: CompanyFields;
    set: SetField;
    nameRef: RefObject<HTMLInputElement>;
    areaRef: RefObject<HTMLInputElement>;
}): ReactElement {
    return (
        <Card>
            <CardHeader>
                <CardTitle className="text-base font-semibold">
                    {isNew ? 'Set up your company' : 'Company profile'}
                </CardTitle>
                <CardDescription>
                    {isNew
                        ? 'Your business name and details, as customers see them. Reports and billing need it.'
                        : 'Update your business details.'}
                </CardDescription>
            </CardHeader>
            <CardContent className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div className="sm:col-span-2">
                    <TextField
                        id="company-name"
                        label="Business name"
                        inputRef={nameRef}
                        required
                        value={form.name}
                        onValue={(v) => {
                            set('name', v);
                        }}
                        placeholder="e.g. Gulf Coast Lawn Care"
                    />
                </div>
                <TextField
                    id="company-zip"
                    label="Zip code / service area"
                    inputRef={areaRef}
                    required
                    maxLength={20}
                    value={form.service_area}
                    onValue={(v) => {
                        set('service_area', v);
                    }}
                    placeholder="74801"
                />
                <TextField
                    id="company-radius"
                    label="Service radius (km)"
                    type="number"
                    min="1"
                    max="500"
                    required
                    value={form.service_radius_km}
                    onValue={(v) => {
                        set('service_radius_km', v);
                    }}
                />
                <TextField
                    id="company-rate"
                    label="Hourly rate (USD)"
                    type="number"
                    min="1"
                    max="9999"
                    required
                    value={form.hourly_rate}
                    onValue={(v) => {
                        set('hourly_rate', v);
                    }}
                />
            </CardContent>
        </Card>
    );
}

function SaveBar({
    count,
    savedAt,
    saving,
    canSave,
    isNew,
}: {
    count: number;
    savedAt: number | null;
    saving: boolean;
    canSave: boolean;
    isNew: boolean;
}): ReactElement {
    let note = `${String(count)} specialt${count === 1 ? 'y' : 'ies'} selected`;
    if (count === 0) note = 'Select at least one specialty to continue.';
    else if (savedAt)
        note = `Saved at ${new Date(savedAt).toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit' })}`;
    return (
        <div className="sticky bottom-0 z-10 -mx-2 flex items-center justify-between gap-3 border-t border-border bg-background p-3 sm:mx-0 sm:rounded-xl sm:border">
            <div className="min-w-0 text-xs text-muted-foreground">
                <span>{note}</span>
            </div>
            <Button type="submit" loading={saving} disabled={!canSave}>
                {isNew ? 'Create company' : 'Save changes'}
            </Button>
        </div>
    );
}

/** Save posts the whole form with the picked services; the server answers with the business as it now stands. */
function useCompanySave(onSaved: (c: Company) => void) {
    const [saving, setSaving] = useState(false);
    const [error, setError] = useState<string | null>(null);
    const [savedAt, setSavedAt] = useState<number | null>(null);
    const save = async (body: Record<string, unknown>): Promise<void> => {
        setSaving(true);
        setError(null);
        try {
            const data = await postJson<{ company: Company }>('/portal/account/company', body);
            onSaved(data.company);
            setSavedAt(Date.now());
        } catch (err: unknown) {
            setError(err instanceof Error ? err.message : 'We couldn’t save your business. Try again.');
        } finally {
            setSaving(false);
        }
    };
    return { saving, error, savedAt, save };
}

export function CompanyForm({
    company,
    specialties,
    initialFocus,
    onSaved,
}: {
    company: Company | null;
    specialties: Specialty[];
    initialFocus: string;
    onSaved: (c: Company) => void;
}): ReactElement {
    const [form, setForm] = useState(() => fieldsOf(company));
    const [selected, setSelected] = useState<number[]>(() => (company?.specialty_subtypes ?? []).map((s) => s.id));
    const { saving, error, savedAt, save } = useCompanySave(onSaved);
    const nameRef = useRef<HTMLInputElement>(null);
    const areaRef = useRef<HTMLInputElement>(null);
    const searchRef = useRef<HTMLInputElement>(null);
    const [refs] = useState(() => ({
        business_name: nameRef,
        company: nameRef,
        service_area: areaRef,
        services: searchRef,
        primary_specialty: searchRef,
    }));
    useFocusFromLink(initialFocus, refs);
    const set: SetField = (key, value) => {
        setForm((prev) => ({ ...prev, [key]: value }));
    };

    const submit = (e: FormEvent) => {
        e.preventDefault();
        void save(payloadOf(form, selected));
    };

    return (
        <form onSubmit={submit} className="space-y-3">
            <BasicsCard isNew={!company} form={form} set={set} nameRef={nameRef} areaRef={areaRef} />
            <BrandingCard
                logoUrl={company?.logo_url ?? null}
                color={form.brand_color}
                onColor={(c) => {
                    set('brand_color', c);
                }}
            />
            <BillingCard form={form} set={set} />
            {specialties.length > 0 && (
                <SpecialtyPicker
                    specialties={specialties}
                    selected={selected}
                    onToggle={(id) => {
                        setSelected((prev) => (prev.includes(id) ? prev.filter((x) => x !== id) : [...prev, id]));
                    }}
                    onClear={() => {
                        setSelected([]);
                    }}
                    searchRef={searchRef}
                />
            )}
            {error && (
                <Card className="border-destructive/40 bg-destructive/5">
                    <CardContent className="p-3 text-sm text-destructive">{error}</CardContent>
                </Card>
            )}
            <SaveBar
                count={selected.length}
                savedAt={savedAt}
                saving={saving}
                canSave={Boolean(form.name && form.service_area) && selected.length > 0}
                isNew={!company}
            />
        </form>
    );
}
