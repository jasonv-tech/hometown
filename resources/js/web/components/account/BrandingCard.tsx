import { useState, type ReactElement } from 'react';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { csrfToken } from '@/lib/csrf';
import { readJson, readJsonOrNull } from '@/lib/json';

const LOGO_URL = '/portal/account/company/logo';

async function uploadLogo(file: File): Promise<string | null> {
    const fd = new FormData();
    fd.append('logo', file);
    const res = await fetch(LOGO_URL, {
        method: 'POST',
        headers: { 'X-CSRF-TOKEN': csrfToken(), Accept: 'application/json' },
        credentials: 'same-origin',
        body: fd,
    });
    if (!res.ok) {
        const data = await readJsonOrNull<{ message?: string }>(res);
        throw new Error(data?.message ?? `Upload failed (${String(res.status)})`);
    }
    return (await readJson<{ logo_url: string | null }>(res)).logo_url;
}

function Logo({ initialUrl }: { initialUrl: string | null }): ReactElement {
    const [logoUrl, setLogoUrl] = useState(initialUrl);
    const [uploading, setUploading] = useState(false);
    const [logoError, setLogoError] = useState<string | null>(null);

    const upload = (file: File): void => {
        setUploading(true);
        setLogoError(null);
        uploadLogo(file)
            .then(setLogoUrl)
            .catch((e: unknown) => {
                setLogoError(e instanceof Error ? e.message : 'Upload failed.');
            })
            .finally(() => {
                setUploading(false);
            });
    };
    const remove = (): void => {
        fetch(LOGO_URL, {
            method: 'DELETE',
            headers: { 'X-CSRF-TOKEN': csrfToken(), Accept: 'application/json' },
            credentials: 'same-origin',
        })
            .then(() => {
                setLogoUrl(null);
            })
            .catch(() => undefined);
    };

    return (
        <div className="flex items-center gap-4">
            <div className="flex h-20 w-20 shrink-0 items-center justify-center overflow-hidden rounded-xl border border-border bg-muted/40">
                {logoUrl ? (
                    <img src={logoUrl} alt="Company logo" className="h-full w-full object-contain" />
                ) : (
                    <span className="text-xs text-muted-foreground">No logo</span>
                )}
            </div>
            <div className="flex-1 space-y-2">
                <div className="flex flex-wrap items-center gap-2">
                    <label className="inline-flex cursor-pointer items-center gap-2 rounded-lg border border-border bg-background px-3 py-1.5 text-xs font-medium transition-colors hover:bg-muted">
                        <input
                            type="file"
                            accept="image/png,image/jpeg,image/webp,image/svg+xml"
                            className="hidden"
                            onChange={(e) => {
                                const f = e.target.files?.[0];
                                if (f) upload(f);
                                e.target.value = '';
                            }}
                        />
                        {uploading ? 'Uploading…' : logoUrl ? 'Replace logo' : 'Upload logo'}
                    </label>
                    {logoUrl && (
                        <button
                            type="button"
                            onClick={remove}
                            className="rounded-lg px-3 py-1.5 text-xs font-medium text-muted-foreground transition-colors hover:bg-muted hover:text-foreground"
                        >
                            Remove
                        </button>
                    )}
                </div>
                <p className="text-xs text-muted-foreground">
                    PNG, JPG, WEBP or SVG · up to 2 MB · 200×200 recommended.
                </p>
                {logoError && <p className="text-xs text-destructive">{logoError}</p>}
            </div>
        </div>
    );
}

/** The logo and accent color customers see on invoices. The logo saves on its own, at once. */
export function BrandingCard({
    logoUrl,
    color,
    onColor,
}: {
    logoUrl: string | null;
    color: string;
    onColor: (color: string) => void;
}): ReactElement {
    return (
        <Card>
            <CardHeader>
                <CardTitle className="text-base font-semibold">Branding</CardTitle>
                <CardDescription>The logo and accent color your customers see on invoices.</CardDescription>
            </CardHeader>
            <CardContent className="space-y-4">
                <Logo initialUrl={logoUrl} />
                <div className="space-y-1.5">
                    <Label htmlFor="brand-color">Accent color</Label>
                    <div className="flex items-center gap-3">
                        <Input
                            id="brand-color"
                            type="color"
                            className="h-10 w-16 cursor-pointer p-1"
                            value={color || '#111827'}
                            onChange={(e) => {
                                onColor(e.target.value);
                            }}
                        />
                        <Input
                            type="text"
                            aria-label="Accent color code"
                            className="flex-1"
                            value={color}
                            onChange={(e) => {
                                onColor(e.target.value);
                            }}
                            placeholder="#111827"
                            maxLength={7}
                        />
                    </div>
                    <p className="text-xs text-muted-foreground">Used as the invoice header bar and total highlight.</p>
                </div>
            </CardContent>
        </Card>
    );
}
