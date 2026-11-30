import React, { useState } from 'react';
import type { LucideIcon } from 'lucide-react';
import { Check, ClipboardList, Mail, Send, Wrench } from 'lucide-react';
import { PageShell } from '@/components/layouts/PageShell';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { firstError, sendJson } from '@/components/security/usePasswordConfirm';
import { cn } from '@/lib/utils';
import type { User } from '@/types/user';

const UNITS: Record<string, string> = {
    each: 'Each',
    linear_foot: 'Linear foot',
    sq_ft: 'Square foot',
    room: 'Room',
    hour: 'Hour',
    job: 'Whole job',
};

/** Each answer the team can give, as the pro reads it. */
const STATES: Record<string, { label: string; className: string }> = {
    submitted: { label: 'In review', className: 'border-amber-500/30 bg-amber-50 text-amber-900' },
    approved: { label: 'Live', className: 'border-emerald-600/20 bg-emerald-50 text-emerald-800' },
    rejected: { label: 'Declined', className: 'border-border bg-muted text-muted-foreground' },
};

const STEPS: { icon: LucideIcon; title: string; text: string }[] = [
    { icon: Send, title: 'You propose it', text: 'Name the service, its trade and how it is priced.' },
    { icon: Wrench, title: 'We set the hours', text: 'Someone who knows the trade sets the hours and the price band for your area.' },
    { icon: Mail, title: 'It goes live', text: 'We email you, and customers can book it from that day.' },
];

interface Request {
    id: string;
    name: string;
    status: string;
}

function Choice({ id, label, value, onChange, options }: { id: string; label: string; value: string; onChange: (value: string) => void; options: [string, string][] }): React.ReactElement {
    return (
        <div className="space-y-2">
            <Label htmlFor={id}>{label}</Label>
            <Select value={value} onValueChange={onChange}>
                <SelectTrigger id={id} className="w-full">
                    <SelectValue />
                </SelectTrigger>
                <SelectContent>
                    {options.map(([optionValue, optionLabel]) => (
                        <SelectItem key={optionValue} value={optionValue}>
                            {optionLabel}
                        </SelectItem>
                    ))}
                </SelectContent>
            </Select>
        </div>
    );
}

/** The regions a service is asked for, as toggles; the pro's own region comes on. */
function RegionToggles({ regions, chosen, onChange }: { regions: string[]; chosen: string[]; onChange: (chosen: string[]) => void }): React.ReactElement {
    return (
        <fieldset>
            <legend className="text-sm font-medium">Where you offer it</legend>
            <div className="mt-2 flex flex-wrap gap-2">
                {regions.map((code) => {
                    const on = chosen.includes(code);
                    return (
                        <button
                            key={code}
                            type="button"
                            aria-pressed={on}
                            onClick={() => {
                                onChange(on ? chosen.filter((c) => c !== code) : [...chosen, code]);
                            }}
                            className={cn(
                                'inline-flex items-center gap-1.5 rounded-full border px-3.5 py-1.5 text-sm font-medium transition-colors',
                                on ? 'border-foreground bg-foreground text-background' : 'border-border bg-card text-muted-foreground hover:text-foreground',
                            )}
                        >
                            {on ? <Check className="h-3.5 w-3.5" aria-hidden="true" /> : null}
                            {code}
                        </button>
                    );
                })}
            </div>
        </fieldset>
    );
}

function RequestForm({ specialties, regions, home, onMade }: { specialties: { slug: string; name: string }[]; regions: string[]; home: string | null; onMade: (request: Request) => void }): React.ReactElement {
    const [name, setName] = useState('');
    const [specialty, setSpecialty] = useState(specialties[0]?.slug ?? '');
    const [unit, setUnit] = useState('each');
    const [chosen, setChosen] = useState<string[]>(home === null ? [] : [home]);
    const [error, setError] = useState<string | null>(null);
    const [busy, setBusy] = useState(false);

    const submit = async (event: React.FormEvent): Promise<void> => {
        event.preventDefault();
        setError(null);
        setBusy(true);
        const result = await sendJson('/portal/contractor/api/service-requests', 'POST', { proposed_name: name, specialty_slug: specialty, unit, regions: chosen });
        setBusy(false);
        if (!result.ok) {
            setError(firstError(result.data));
            return;
        }
        const made = result.data['data'] as { id: string; status: string };
        onMade({ id: made.id, name, status: made.status });
        setName('');
    };

    return (
        <form onSubmit={(event) => void submit(event)} className="space-y-5">
            <div className="space-y-2">
                <Label htmlFor="svc-name">Service</Label>
                <Input
                    id="svc-name"
                    required
                    maxLength={120}
                    value={name}
                    onChange={(e) => {
                        setName(e.target.value);
                    }}
                    placeholder="Pressure washing"
                />
            </div>
            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <Choice id="svc-trade" label="Trade" value={specialty} onChange={setSpecialty} options={specialties.map((s) => [s.slug, s.name])} />
                <Choice id="svc-unit" label="Priced by" value={unit} onChange={setUnit} options={Object.entries(UNITS)} />
            </div>
            <RegionToggles regions={regions} chosen={chosen} onChange={setChosen} />
            {error !== null && (
                <p role="alert" className="text-sm text-destructive">
                    {error}
                </p>
            )}
            <div className="flex justify-end border-t border-border pt-5">
                <Button type="submit" disabled={busy || name.trim() === '' || chosen.length === 0}>
                    <Send aria-hidden="true" />
                    Send request
                </Button>
            </div>
        </form>
    );
}

/** Ask Hometown to price a service it does not yet; someone who knows the trade sets its hours. */
export default function ContractorServiceRequest({
    user,
    specialties,
    regions,
    home,
    mine,
}: {
    user: User | null;
    specialties: { slug: string; name: string }[];
    regions: string[];
    home: string | null;
    mine: Request[];
}): React.ReactElement {
    const [list, setList] = useState(mine);

    return (
        <PageShell
            user={user}
            profileContext={null}
            currentPage="contractor-service-request"
            title="Add a service"
            subtitle="Offer a service Hometown does not price yet. Once it is live, customers can book it with you."
        >
            <div className="space-y-6">
                <div className="grid grid-cols-1 gap-6 xl:grid-cols-[1.4fr_1fr]">
                    <Card>
                        <div className="border-b border-border px-5 py-4">
                            <h2 className="text-base font-semibold">New request</h2>
                            <p className="text-sm text-muted-foreground">It takes a minute. We answer by email.</p>
                        </div>
                        <div className="p-5">
                            <RequestForm specialties={specialties} regions={regions} home={home} onMade={(request) => { setList([request, ...list]); }} />
                        </div>
                    </Card>
                    <Card className="h-fit">
                        <div className="border-b border-border px-5 py-4">
                            <h2 className="text-base font-semibold">How it works</h2>
                        </div>
                        <ol className="space-y-5 p-5">
                            {STEPS.map(({ icon: Icon, title, text }, i) => (
                                <li key={title} className="flex gap-4">
                                    <span className="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-primary/20">
                                        <Icon className="h-4 w-4 text-foreground" aria-hidden="true" />
                                    </span>
                                    <span>
                                        <span className="block text-sm font-semibold">
                                            {i + 1}. {title}
                                        </span>
                                        <span className="mt-0.5 block text-sm text-muted-foreground">{text}</span>
                                    </span>
                                </li>
                            ))}
                        </ol>
                    </Card>
                </div>

                <Card>
                    <div className="border-b border-border px-5 py-4">
                        <h2 className="text-base font-semibold">Your requests</h2>
                    </div>
                    {list.length === 0 ? (
                        <div className="flex flex-col items-center px-6 py-10 text-center">
                            <span className="inline-flex h-11 w-11 items-center justify-center rounded-xl bg-muted">
                                <ClipboardList className="h-5 w-5 text-muted-foreground" aria-hidden="true" />
                            </span>
                            <p className="mt-3 text-sm font-semibold">No requests yet</p>
                            <p className="mt-1 text-sm text-muted-foreground">The services you propose show here with our answer.</p>
                        </div>
                    ) : (
                        <ul className="divide-y divide-border">
                            {list.map((request) => {
                                const state = STATES[request.status] ?? { label: request.status, className: 'border-border bg-muted' };
                                return (
                                    <li key={request.id} className="flex items-center justify-between gap-4 px-5 py-3.5">
                                        <span className="text-sm font-medium">{request.name}</span>
                                        <span className={cn('rounded-full border px-2.5 py-1 text-xs font-semibold', state.className)}>{state.label}</span>
                                    </li>
                                );
                            })}
                        </ul>
                    )}
                </Card>
            </div>
        </PageShell>
    );
}
