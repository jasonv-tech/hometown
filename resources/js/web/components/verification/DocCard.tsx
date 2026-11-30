import { useRef, type ChangeEvent, type ComponentType, type ReactElement } from 'react';
import {
    IconAlertCircle as AlertCircle,
    IconCircleCheck as CheckCircle2,
    IconClock as Clock,
    IconFileText as FileText,
    IconPhoto as ImageIcon,
    IconTrash as Trash2,
    IconUpload as Upload,
} from '@/components/icons';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { cn } from '@/lib/utils';
import type { DocKind, DocStatus, VerificationDocument } from './verificationData';

const BADGES: Record<
    DocStatus,
    { label: string; cls: string; Icon: ComponentType<{ className?: string | undefined }> }
> = {
    pending: { label: 'Pending', cls: 'border-border bg-muted text-warning-ink', Icon: Clock },
    approved: { label: 'Approved', cls: 'border-success/30 bg-success/10 text-success-ink', Icon: CheckCircle2 },
    rejected: { label: 'Rejected', cls: 'border-destructive/30 bg-destructive/10 text-danger-ink', Icon: AlertCircle },
};

function DocStatusBadge({ status }: { status: DocStatus }): ReactElement {
    const { label, cls, Icon } = BADGES[status];
    return (
        <span
            className={cn(
                'inline-flex items-center gap-1 rounded-full border px-2 py-0.5 text-[11px] font-semibold',
                cls,
            )}
        >
            <Icon className="h-3 w-3" />
            {label}
        </span>
    );
}

/** The document as sent: a photo shows, anything else is named; it opens in a new tab. */
function Preview({ doc, label }: { doc: VerificationDocument; label: string }): ReactElement {
    return (
        <a
            href={doc.preview_url}
            target="_blank"
            rel="noopener noreferrer"
            className="block overflow-hidden rounded-lg border border-border bg-muted/30 transition-shadow hover:shadow-sm"
        >
            {(doc.mime_type ?? '').startsWith('image/') ? (
                <img
                    src={doc.preview_url}
                    alt={doc.original_name ?? label}
                    className="block max-h-48 w-full object-cover"
                />
            ) : (
                <div className="flex items-center gap-3 px-4 py-3">
                    <FileText className="h-5 w-5 text-foreground" />
                    <span className="truncate text-sm font-medium">{doc.original_name ?? 'Document'}</span>
                </div>
            )}
        </a>
    );
}

function OnFile({
    doc,
    label,
    busy,
    onPick,
    onWithdraw,
}: {
    doc: VerificationDocument;
    label: string;
    busy: boolean;
    onPick: () => void;
    onWithdraw: () => void;
}): ReactElement {
    // An approved document stays: there is nothing to replace.
    const locked = busy || doc.status === 'approved';
    return (
        <div className="space-y-3">
            <Preview doc={doc} label={label} />
            {doc.rejection_reason && (
                <div className="rounded-lg border border-destructive/30 bg-destructive/10 px-3 py-2 text-xs text-danger-ink">
                    <strong>Rejected:</strong> {doc.rejection_reason}
                </div>
            )}
            <div className="flex items-center justify-between gap-2">
                <Button variant="outline" size="sm" onClick={onPick} disabled={locked}>
                    <Upload className="h-3.5 w-3.5" />
                    Replace
                </Button>
                <Button
                    variant="ghost"
                    size="sm"
                    onClick={onWithdraw}
                    disabled={locked}
                    className="text-danger-ink hover:bg-destructive/10 hover:text-danger-ink"
                >
                    <Trash2 className="h-3.5 w-3.5" />
                    Remove
                </Button>
            </div>
        </div>
    );
}

function UploadSpot({ busy, onPick }: { busy: boolean; onPick: () => void }): ReactElement {
    return (
        <button
            type="button"
            onClick={onPick}
            disabled={busy}
            className="group flex w-full flex-col items-center justify-center gap-2 rounded-xl border-2 border-dashed border-border bg-muted/20 px-4 py-8 transition-colors hover:border-foreground/25 hover:bg-muted disabled:opacity-60"
        >
            <ImageIcon className="h-6 w-6 text-muted-foreground group-hover:text-foreground" />
            <span className="text-sm font-medium text-foreground">{busy ? 'Uploading…' : 'Upload document'}</span>
            <span className="text-[11px] text-muted-foreground">JPG · PNG · HEIC · PDF · max 12 MB</span>
        </button>
    );
}

/** One kind of document: what is on file for it, or the place to upload it. */
export function DocCard({
    kind,
    doc,
    busy,
    onUpload,
    onWithdraw,
}: {
    kind: DocKind;
    doc: VerificationDocument | undefined;
    busy: boolean;
    onUpload: (file: File) => void;
    onWithdraw: (doc: VerificationDocument) => void;
}): ReactElement {
    const inputRef = useRef<HTMLInputElement>(null);
    const pick = (): void => inputRef.current?.click();
    const picked = (e: ChangeEvent<HTMLInputElement>) => {
        const file = e.target.files?.[0];
        if (file) onUpload(file);
        e.target.value = '';
    };
    return (
        <Card className="h-full">
            <CardHeader className="flex flex-row items-start justify-between gap-2 pb-2">
                <div>
                    <CardTitle className="text-sm font-semibold">{kind.label}</CardTitle>
                    <CardDescription className="text-xs">{kind.helper}</CardDescription>
                </div>
                {doc ? <DocStatusBadge status={doc.status} /> : null}
            </CardHeader>
            <CardContent>
                {doc ? (
                    <OnFile
                        doc={doc}
                        label={kind.label}
                        busy={busy}
                        onPick={pick}
                        onWithdraw={() => {
                            onWithdraw(doc);
                        }}
                    />
                ) : (
                    <UploadSpot busy={busy} onPick={pick} />
                )}
                <input
                    ref={inputRef}
                    type="file"
                    aria-label={`Upload ${kind.label}`}
                    accept="image/jpeg,image/png,image/webp,image/heic,image/heif,application/pdf"
                    className="hidden"
                    onChange={picked}
                />
            </CardContent>
        </Card>
    );
}
