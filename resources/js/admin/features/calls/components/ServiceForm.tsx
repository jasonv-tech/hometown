import type { ReactElement } from 'react';
import * as React from 'react';
import { Zap } from 'lucide-react';
import { useQuery } from '@tanstack/react-query';
import { useDebounceValue } from 'usehooks-ts';
import { api } from '@/admin/lib/api-client';
import { Input } from '@/admin/ui/input';
import { Textarea } from '@/admin/ui/textarea';
import { Label } from '@/admin/ui/label';
import { useCallStore } from '@/admin/features/calls/store';
import { callsApi } from '@/admin/features/calls/api';

interface ServiceType {
    id: number;
    name: string;
    tags: string[];
}

/** Service types whose name has what was typed; the server caches and trims the list so large taxonomies stay quick. */
function useServiceTypes(q: string): ServiceType[] {
    const { data } = useQuery({
        queryKey: ['service-types', q],
        queryFn: async () => {
            const res = await api.get<{ data: ServiceType[] }>('/dashboard/v2/api/service-types', { params: { q } });
            return res.data.data;
        },
        staleTime: 5 * 60_000,
        gcTime: 10 * 60_000,
    });
    return data ?? [];
}

/** True while the typed inputs differ from the ones last quoted. */
function inputsMoved(typed: string[], settled: string[]): boolean {
    return typed.some((value, i) => value !== settled[i]);
}

/**
 * Quotes the call as the rep types. A 2s debounce across the quote inputs lets the rep finish typing first; with a
 * 5-minute staleTime the same zip, service and description never re-hit within the call. Returns the settled service.
 */
function useLiveQuote(): string {
    const zipcode = useCallStore((s) => s.zipcode.trim());
    const serviceType = useCallStore((s) => s.serviceType.trim());
    const description = useCallStore((s) => s.description.trim());
    const preferredCompanyId = useCallStore((s) => s.preferredCompanyId);
    const pristineFromDraft = useCallStore((s) => s.pristineFromDraft);
    const setQuote = useCallStore((s) => s.setQuote);
    const setStatus = useCallStore((s) => s.setStatus);
    const setRecomputing = useCallStore((s) => s.setRecomputing);
    const [zip] = useDebounceValue(zipcode, 2000);
    const [service] = useDebounceValue(serviceType, 2000);
    const [desc] = useDebounceValue(description, 2000);

    const quoteQuery = useQuery({
        queryKey: ['call-quote', zip, service, desc, preferredCompanyId],
        queryFn: () =>
            callsApi.quote({
                zipcode: zip,
                service_type: service,
                description: desc || null,
                slot_count: 3,
                preferred_company_id: preferredCompanyId ?? undefined,
            }),
        // Skip the quote while a draft is still in its pristine hydrated state, the rep just opened it and should see
        // the saved slot directly, not watch a skeleton repopulate. Any edit clears pristineFromDraft and the query
        // fires like normal.
        enabled: zip.length >= 3 && service.length > 0 && !pristineFromDraft,
        staleTime: 5 * 60_000,
        gcTime: 10 * 60_000,
        refetchOnWindowFocus: false,
        refetchOnReconnect: false,
    });

    // Show "AI thinking" the moment the rep diverges from the last quoted inputs, even before the 2s debounce fires,
    // so the cards visibly flip to skeleton instead of sitting on stale numbers. More in
    // docs/internal/audit/ServiceForm.tsx.md.
    const hasQuoteInputs = zipcode.length >= 3 && serviceType.length > 0;
    const pending = inputsMoved([zipcode, serviceType, description], [zip, service, desc]) || quoteQuery.isFetching;
    const willRecompute = !pristineFromDraft && hasQuoteInputs && pending;

    React.useEffect(() => {
        setRecomputing(willRecompute);
    }, [willRecompute, setRecomputing]);

    React.useEffect(() => {
        if (quoteQuery.data) setQuote(quoteQuery.data);
        else if (quoteQuery.isFetching) setStatus('quoting');
    }, [quoteQuery.data, quoteQuery.isFetching, setQuote, setStatus]);

    return service;
}

export function ServiceForm(): ReactElement {
    const zipcode = useCallStore((s) => s.zipcode);
    const setZip = useCallStore((s) => s.setZip);
    const serviceType = useCallStore((s) => s.serviceType);
    const setService = useCallStore((s) => s.setService);
    const description = useCallStore((s) => s.description);
    const setDescription = useCallStore((s) => s.setDescription);
    const debouncedService = useLiveQuote();
    const suggestions = useServiceTypes(debouncedService);

    return (
        <div className="space-y-4">
            <div className="grid grid-cols-2 gap-3">
                <div>
                    <Label htmlFor="zip">ZIP code</Label>
                    <Input
                        id="zip"
                        placeholder="e.g. 39520"
                        value={zipcode}
                        onChange={(e) => {
                            setZip(e.target.value);
                        }}
                        maxLength={10}
                    />
                </div>
                <div>
                    <Label htmlFor="service">Service type</Label>
                    <Input
                        id="service"
                        list="service-types"
                        placeholder="e.g. Plumbing"
                        value={serviceType}
                        onChange={(e) => {
                            setService(e.target.value);
                        }}
                        autoComplete="off"
                    />
                    <datalist id="service-types">
                        {suggestions.map((s) => (
                            <option key={s.id} value={s.name}>
                                {s.tags.length ? s.tags.slice(0, 3).join(' · ') : ''}
                            </option>
                        ))}
                    </datalist>
                    {suggestions.length === 0 && debouncedService.length >= 2 ? (
                        <p className="mt-1 text-xs text-[hsl(var(--v2-fg-subtle))]">
                            No exact match. We'll still look up contractors using what you typed.
                        </p>
                    ) : null}
                </div>
            </div>
            <div>
                <Label htmlFor="description">What's the problem?</Label>
                <Textarea
                    id="description"
                    placeholder="e.g. The garbage disposal hums but doesn't spin."
                    value={description}
                    onChange={(e) => {
                        setDescription(e.target.value);
                    }}
                    rows={3}
                />
            </div>
            <div className="flex items-center gap-2 text-xs text-[hsl(var(--v2-fg-subtle))]">
                <Zap className="size-3.5 text-[hsl(var(--v2-fg))]" />
                <span>Live quote updates as you type ZIP + service.</span>
            </div>
        </div>
    );
}
