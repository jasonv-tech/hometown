import type { ReactElement } from 'react';
import { useCallback } from 'react';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

export function SlugInput({ value, onChange }: { value: string; onChange: (v: string) => void }): ReactElement {
    const handleChange = useCallback(
        (raw: string) => {
            const slug = raw
                .toLowerCase()
                .replace(/[^a-z0-9-]/g, '-')
                .replace(/-+/g, '-')
                .replace(/^-/, '');
            onChange(slug);
        },
        [onChange],
    );

    return (
        <div>
            <Label htmlFor="slug">Public URL</Label>
            <div className="mt-1.5 flex items-center gap-0">
                <span className="inline-flex h-10 items-center rounded-l-md border border-r-0 border-input bg-muted px-3 text-sm text-muted-foreground">
                    {window.location.host}/b/
                </span>
                <Input
                    id="slug"
                    value={value}
                    onChange={(e) => {
                        handleChange(e.target.value);
                    }}
                    className="flex-1 rounded-l-none"
                    placeholder="your-business"
                />
            </div>
            <p className="mt-1 text-xs text-muted-foreground">
                {value ? (
                    <>
                        Your page will be at{' '}
                        <span className="font-medium">
                            {window.location.host}/b/{value}
                        </span>
                    </>
                ) : (
                    'Availability is checked when you save.'
                )}
            </p>
        </div>
    );
}
