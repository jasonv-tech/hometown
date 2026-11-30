import type { ReactElement, ReactNode } from 'react';
import { X } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { useEscapeCloses } from '@/hooks/useEscapeCloses';

interface FormPanelProps {
    title: string;
    onClose: () => void;
    onSubmit: () => void;
    saving: boolean;
    submitLabel: string;
    /** What the submit button says while it saves. */
    savingLabel?: string;
    className?: string;
    children: ReactNode;
}

/** A form that opens in place above a list: its title, a close button that Escape also presses, and Cancel and submit. */
export function FormPanel({
    title,
    onClose,
    onSubmit,
    saving,
    submitLabel,
    savingLabel = 'Saving…',
    className = 'mb-6',
    children,
}: FormPanelProps): ReactElement {
    useEscapeCloses(onClose);

    return (
        <Card className={className}>
            <CardHeader className="flex flex-row items-center justify-between pb-4">
                <CardTitle className="text-base font-semibold">{title}</CardTitle>
                <Button
                    variant="ghost"
                    size="sm"
                    className="h-11 w-11 p-0 sm:h-8 sm:w-8"
                    onClick={onClose}
                    aria-label="Close"
                >
                    <X className="h-4 w-4" />
                </Button>
            </CardHeader>
            <CardContent>
                {children}
                <div className="mt-5 flex items-center justify-end gap-3">
                    <Button variant="outline" onClick={onClose} disabled={saving}>
                        Cancel
                    </Button>
                    <Button onClick={onSubmit} disabled={saving}>
                        {saving ? savingLabel : submitLabel}
                    </Button>
                </div>
            </CardContent>
        </Card>
    );
}
