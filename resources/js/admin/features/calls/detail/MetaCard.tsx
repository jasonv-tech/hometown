import type { ReactElement } from 'react';
import { Card, CardHeader, CardTitle, CardContent, CardDescription } from '@/admin/ui/card';
import { Badge } from '@/admin/ui/badge';
import { FileText } from 'lucide-react';
import { statusTone } from '../draftStatus';
import { formatRelative } from '@/admin/lib/formatters';
import type { CallDetailProps, CallDraftRecord } from './types';

export function MetaCard({ draft, rep }: { draft: CallDraftRecord; rep: CallDetailProps['rep'] }): ReactElement {
    return (
        <Card>
            <CardHeader>
                <CardTitle className="flex items-center gap-2">
                    <FileText className="size-4 text-[hsl(var(--v2-fg))]" />
                    Draft meta
                </CardTitle>
                <CardDescription>Lifecycle + attribution</CardDescription>
            </CardHeader>
            <CardContent className="space-y-2 text-sm">
                <div className="flex items-center justify-between">
                    <span className="text-[hsl(var(--v2-fg-muted))]">Status</span>
                    <Badge tone={statusTone(draft.status)}>{draft.status}</Badge>
                </div>
                {rep ? (
                    <div className="flex items-center justify-between">
                        <span className="text-[hsl(var(--v2-fg-muted))]">Rep</span>
                        <span className="text-[hsl(var(--v2-fg))]">{rep.name}</span>
                    </div>
                ) : null}
                <div className="flex items-center justify-between">
                    <span className="text-[hsl(var(--v2-fg-muted))]">Created</span>
                    <span className="text-[hsl(var(--v2-fg))]">{formatRelative(draft.created_at)}</span>
                </div>
                <div className="flex items-center justify-between">
                    <span className="text-[hsl(var(--v2-fg-muted))]">Updated</span>
                    <span className="text-[hsl(var(--v2-fg))]">{formatRelative(draft.updated_at)}</span>
                </div>
                {draft.locked_by_user_id ? (
                    <div className="flex items-center justify-between">
                        <span className="text-[hsl(var(--v2-fg-muted))]">Lock</span>
                        <Badge tone="warning">
                            #{draft.locked_by_user_id}
                            {draft.locked_at ? ` · ${formatRelative(draft.locked_at)}` : ''}
                        </Badge>
                    </div>
                ) : null}
            </CardContent>
        </Card>
    );
}
