import type { ReactElement } from 'react';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { cn } from '@/lib/utils';

/*  Types                                                              */

import type { ServiceData } from '@/web/components/quick-schedule/types';
import { PricingPicker } from '@/web/components/quick-schedule/PricingPicker';

export function StepService({
    data,
    onChange,
}: {
    data: ServiceData;
    onChange: (d: ServiceData) => void;
}): ReactElement {
    return (
        <div className="space-y-5">
            <div>
                <Label htmlFor="service-type">Service Type *</Label>
                <select
                    id="service-type"
                    value={data.type}
                    onChange={(e) => {
                        onChange({ ...data, type: e.target.value });
                    }}
                    className={cn(
                        'mt-1.5 flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm',
                        'ring-offset-background focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none',
                    )}
                >
                    <option value="">Select a service…</option>
                    {SERVICE_TYPES.map((s) => (
                        <option key={s} value={s}>
                            {s}
                        </option>
                    ))}
                </select>
            </div>

            <div>
                <Label htmlFor="service-desc">Description</Label>
                <Textarea
                    id="service-desc"
                    placeholder="Describe the work to be done…"
                    value={data.description}
                    rows={4}
                    className="mt-1.5"
                    onChange={(e) => {
                        onChange({ ...data, description: e.target.value });
                    }}
                />
            </div>

            {/* Pricing toggle: manual vs AI estimate */}
            <PricingPicker data={data} onChange={onChange} />
        </div>
    );
}

const SERVICE_TYPES = [
    'General repair',
    'Plumbing',
    'Electrical',
    'HVAC',
    'Painting',
    'Carpentry',
    'Cleaning',
    'Landscaping',
    'Roofing',
    'Flooring',
    'Other',
] as const;

/*  Step Indicator                                                     */
