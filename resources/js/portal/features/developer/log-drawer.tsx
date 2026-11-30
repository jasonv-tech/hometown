import React from 'react';
import { toast } from 'sonner';
import { Button } from '@/components/ui/button';
import { Drawer } from '@/components/ui/Drawer';
import Skeleton from '@/components/ui/Skeleton';
import { IconCopy } from '@/components/icons';
import type { Json } from '@/components/security/usePasswordConfirm';
import type { Translate } from '@/portal/copy/use-copy';
import type { RequestRow } from './types';
import { useJson } from './use-json';

interface Detail {
    path: string;
    request_body: unknown;
    response_body: unknown;
    expires_at: string;
    curl: string;
}

function Block({
    title,
    children,
    onCopy,
    copyLabel,
}: {
    title: string;
    children: string;
    onCopy?: () => void;
    copyLabel?: string;
}): React.ReactElement {
    return (
        <section className="space-y-1.5">
            <div className="flex items-center justify-between">
                <h3 className="text-sm font-medium text-foreground">{title}</h3>
                {onCopy === undefined ? null : (
                    <Button size="sm" variant="ghost" onClick={onCopy} aria-label={copyLabel}>
                        <IconCopy className="h-4 w-4" />
                    </Button>
                )}
            </div>
            <pre className="max-h-80 overflow-auto rounded-md bg-muted px-3 py-2.5 text-xs leading-relaxed text-foreground">
                {children}
            </pre>
        </section>
    );
}

const readDetail = (body: Json): Detail => body as unknown as Detail;

/** Whether the request sent photos, which the log keeps only as their hash. */
function hasPhotos(body: unknown): boolean {
    if (typeof body !== 'object' || body === null || !('input' in body)) return false;
    const input: unknown = body.input;
    return (
        typeof input === 'object' &&
        input !== null &&
        'images' in input &&
        Array.isArray(input.images) &&
        input.images.length > 0
    );
}

/** One call in full: what was sent and answered while it is kept, and a curl that sends it again. */
export function LogDrawer({
    row,
    t,
    onClose,
}: {
    row: RequestRow | null;
    t: Translate;
    onClose: () => void;
}): React.ReactElement {
    const { data: detail, error } = useJson(row === null ? null : `/portal/api/developer/logs/${row.id}`, readDetail);
    const show = (value: unknown): string => (value === null ? t('logs.noBody') : JSON.stringify(value, null, 2));

    return (
        <Drawer
            open={row !== null}
            onOpenChange={(open) => {
                if (!open) onClose();
            }}
            title={row === null ? '' : `${row.method} ${row.route}`}
            description={row?.id}
            width="max-w-2xl"
        >
            <div className="space-y-5 px-6 pt-2 pb-6">
                {error === null ? null : <p className="text-sm text-muted-foreground">{error}</p>}
                {detail === null && error === null ? <Skeleton className="h-40 w-full" /> : null}
                {detail === null ? null : (
                    <>
                        <Block title={t('logs.request')}>{show(detail.request_body)}</Block>
                        <Block title={t('logs.response')}>{show(detail.response_body)}</Block>
                        <Block
                            title={t('logs.curl')}
                            copyLabel={t('secret.copy')}
                            onCopy={() => {
                                void navigator.clipboard.writeText(detail.curl);
                                toast.success(t('secret.copied'));
                            }}
                        >
                            {detail.curl}
                        </Block>
                        {hasPhotos(detail.request_body) ? (
                            <p className="text-xs text-muted-foreground">{t('logs.photosNote')}</p>
                        ) : null}
                    </>
                )}
            </div>
        </Drawer>
    );
}
