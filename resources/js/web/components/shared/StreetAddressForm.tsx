import type { ReactElement } from 'react';
import React, { useId, useState } from 'react';
import { toast } from 'sonner';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { csrfToken } from '@/lib/csrf';
import { readJsonOrNull } from '@/lib/json';

interface Refusal {
    errors?: { address?: string[] };
    message?: string;
}

/**
 * The street of a job known only by its ZIP. Its customer or its pro gives it
 * here, and the notices that asked for it stop.
 */
// eslint-disable-next-line @typescript-eslint/no-unnecessary-type-parameters -- the caller names the shape its endpoint answers with
export function StreetAddressForm<T>({
    endpoint,
    onSaved,
}: {
    endpoint: string;
    onSaved: (response: T) => void;
}): ReactElement {
    const id = useId();
    const [value, setValue] = useState('');
    const [saving, setSaving] = useState(false);
    const [error, setError] = useState<string | null>(null);

    const submit = async (event: React.FormEvent): Promise<void> => {
        event.preventDefault();
        setSaving(true);
        setError(null);
        try {
            const res = await fetch(endpoint, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken(),
                    Accept: 'application/json',
                },
                credentials: 'same-origin',
                body: JSON.stringify({ address: value }),
            });
            if (!res.ok) {
                const refusal = await readJsonOrNull<Refusal>(res);
                setError(
                    refusal?.errors?.address?.[0] ?? refusal?.message ?? 'We couldn’t save the address. Try again.',
                );
                return;
            }
            onSaved((await res.json()) as T);
            toast.success('Address saved');
        } catch {
            setError('We couldn’t reach the server. Check your connection and try again.');
        } finally {
            setSaving(false);
        }
    };

    return (
        <form onSubmit={(a) => void submit(a)} noValidate className="mt-2 space-y-1.5">
            <label htmlFor={id} className="sr-only">
                Street address
            </label>
            <div className="flex gap-2">
                <Input
                    id={id}
                    value={value}
                    onChange={(e) => {
                        setValue(e.target.value);
                    }}
                    placeholder="12 Pine St, Biloxi"
                    autoComplete="street-address"
                    aria-invalid={error ? true : undefined}
                    aria-describedby={error ? `${id}-error` : undefined}
                    className="h-10 min-w-0 flex-1"
                />
                <Button type="submit" loading={saving} disabled={value.trim() === ''} className="h-10 shrink-0">
                    Save
                </Button>
            </div>
            {error ? (
                <p id={`${id}-error`} role="alert" className="text-xs text-destructive">
                    {error}
                </p>
            ) : null}
        </form>
    );
}
