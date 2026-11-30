import type { ReactElement } from 'react';
import { FileText } from 'lucide-react';
import { Card, CardHeader, CardTitle, CardContent, CardDescription } from '@/admin/ui/card';
import { Badge } from '@/admin/ui/badge';
import { formatRelative } from '@/admin/lib/formatters';
import { TYPE_LABELS, type Doc, type DocStatus } from './types';

function DocStatusBadge({ status }: { status: DocStatus }): ReactElement {
    if (status === 'approved') return <Badge tone="success">Approved</Badge>;
    if (status === 'rejected') return <Badge tone="destructive">Rejected</Badge>;
    return <Badge tone="warning">Pending</Badge>;
}

function DocItem({ d }: { d: Doc }): ReactElement {
    return (
        <li className="rounded-[var(--v2-radius-md)] border border-[hsl(var(--v2-border))] p-3">
            <div className="flex items-start justify-between gap-3">
                <div className="min-w-0">
                    <p className="text-sm font-semibold text-[hsl(var(--v2-fg))]">{TYPE_LABELS[d.type] ?? d.type}</p>
                    <p className="mt-0.5 truncate text-xs text-[hsl(var(--v2-fg-muted))]">
                        {d.original_name ?? '—'} · uploaded {d.uploaded_at ? formatRelative(d.uploaded_at) : '—'}
                    </p>
                </div>
                <DocStatusBadge status={d.status} />
            </div>
            <a
                href={d.preview_url}
                target="_blank"
                rel="noopener noreferrer"
                className="mt-3 block overflow-hidden rounded-[var(--v2-radius-md)] border border-[hsl(var(--v2-border))] bg-[hsl(var(--v2-surface-2))]"
            >
                {d.mime_type?.startsWith('image/') ? (
                    <img
                        src={d.preview_url}
                        alt={d.original_name ?? d.type}
                        className="block max-h-72 w-full object-cover"
                    />
                ) : (
                    <div className="flex items-center gap-3 px-4 py-4">
                        <FileText className="size-5 text-[hsl(var(--v2-fg))]" />
                        <span className="text-sm font-medium">Open document</span>
                    </div>
                )}
            </a>
            {d.rejection_reason ? (
                <p className="mt-2 rounded-[var(--v2-radius-sm)] bg-[hsl(var(--v2-destructive-soft))] px-3 py-2 text-xs text-[hsl(var(--v2-destructive-fg))]">
                    <strong>Rejected:</strong> {d.rejection_reason}
                </p>
            ) : null}
        </li>
    );
}

export function DocumentsCard({ documents }: { documents: Doc[] }): ReactElement {
    return (
        <Card>
            <CardHeader>
                <CardTitle>Documents ({documents.length})</CardTitle>
                <CardDescription>
                    Click any document to open the original. Image / PDF previews are inline.
                </CardDescription>
            </CardHeader>
            <CardContent>
                {documents.length === 0 ? (
                    <p className="text-sm text-[hsl(var(--v2-fg-muted))]">
                        The contractor hasn't uploaded any documents yet.
                    </p>
                ) : (
                    <ul className="space-y-3">
                        {documents.map((d) => (
                            <DocItem key={d.id} d={d} />
                        ))}
                    </ul>
                )}
            </CardContent>
        </Card>
    );
}
