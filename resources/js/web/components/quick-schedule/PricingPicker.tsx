import { readJson } from '@/lib/json';
import { useState, type ReactElement } from 'react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { cn } from '@/lib/utils';
import { formatDollars } from '@/lib/formatters';
import { toast } from 'sonner';
import { csrfToken } from '@/lib/csrf';

/*  Types                                                              */

import type { ServiceData } from '@/web/components/quick-schedule/types';

type Estimate = NonNullable<ServiceData['aiEstimate']>;

/** Homie's price for the job, from the service and its description; null with a toast when it can't. */
async function estimate(data: ServiceData): Promise<Estimate | null> {
    try {
        const res = await fetch('/portal/contractor/api/quick-schedule/estimate', {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrfToken() },
            body: JSON.stringify({ service_type: data.type, description: data.description || null }),
        });
        if (!res.ok) {
            toast.error('Homie couldn’t estimate this one. Try again, or set the price yourself.');
            return null;
        }
        return (await readJson<{ estimate: Estimate }>(res)).estimate;
    } catch {
        toast.error('We couldn’t reach the server. Check your connection and try again.');
        return null;
    }
}

function ModeButton({ active, label, onClick }: { active: boolean; label: string; onClick: () => void }): ReactElement {
    return (
        <button
            type="button"
            onClick={onClick}
            aria-pressed={active}
            className={cn(
                'rounded-lg border px-3 py-2 text-sm font-medium transition-all',
                active
                    ? 'border-primary bg-primary text-primary-foreground shadow-sm'
                    : 'border-border bg-muted/50 hover:bg-muted',
            )}
        >
            {label}
        </button>
    );
}

function EstimateNote({ e }: { e: Estimate }): ReactElement {
    return (
        <div className="rounded-lg bg-muted p-3 text-sm">
            <p className="font-semibold text-foreground tabular-nums">
                Suggested: {formatDollars(e.suggested)}
                <span className="ml-2 text-xs font-normal text-muted-foreground">
                    Range {formatDollars(e.min)}–{formatDollars(e.max)}
                </span>
            </p>
            {e.rationale && <p className="mt-1 text-xs text-muted-foreground">{e.rationale}</p>}
        </div>
    );
}

function HomieEstimate({ data, onChange }: { data: ServiceData; onChange: (d: ServiceData) => void }): ReactElement {
    const [estimating, setEstimating] = useState(false);
    const request = async () => {
        if (!data.type) {
            toast.error('Pick a service type first');
            return;
        }
        setEstimating(true);
        const e = await estimate(data);
        setEstimating(false);
        if (e) onChange({ ...data, aiEstimate: e, price: String(e.suggested) });
    };
    return (
        <div className="mt-3 space-y-2">
            <Button
                type="button"
                onClick={() => void request()}
                disabled={estimating}
                variant="outline"
                className="w-full"
            >
                {estimating ? 'Estimating…' : data.aiEstimate ? 'Re-estimate' : 'Estimate price with Homie'}
            </Button>
            {data.aiEstimate && <EstimateNote e={data.aiEstimate} />}
        </div>
    );
}

/** The price: the pro's own, or Homie's estimate with its range. */
export function PricingPicker({
    data,
    onChange,
}: {
    data: ServiceData;
    onChange: (d: ServiceData) => void;
}): ReactElement {
    return (
        <div className="rounded-xl border border-border p-4">
            <Label>Pricing</Label>
            <div className="mt-2 grid grid-cols-2 gap-2">
                <ModeButton
                    active={data.pricingMode === 'manual'}
                    label="Set price myself"
                    onClick={() => {
                        onChange({ ...data, pricingMode: 'manual', aiEstimate: null });
                    }}
                />
                <ModeButton
                    active={data.pricingMode === 'ai'}
                    label="Let Homie estimate"
                    onClick={() => {
                        onChange({ ...data, pricingMode: 'ai' });
                    }}
                />
            </div>
            {data.pricingMode === 'manual' ? (
                <div className="mt-3">
                    <Label htmlFor="service-price" className="text-xs text-muted-foreground">
                        Your price (USD)
                    </Label>
                    <Input
                        id="service-price"
                        type="number"
                        min={0}
                        step={1}
                        placeholder="e.g. 250"
                        value={data.price}
                        className="mt-1"
                        onChange={(e) => {
                            onChange({ ...data, price: e.target.value });
                        }}
                    />
                </div>
            ) : (
                <HomieEstimate data={data} onChange={onChange} />
            )}
        </div>
    );
}
