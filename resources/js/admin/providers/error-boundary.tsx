import * as React from 'react';
import { Button } from '@/admin/ui/button';
import { AlertTriangle } from 'lucide-react';

interface Props {
    children: React.ReactNode;
}
interface State {
    error: Error | null;
}

export class RootErrorBoundary extends React.Component<Props, State> {
    override state: State = { error: null };

    static getDerivedStateFromError(error: Error): State {
        return { error };
    }

    override componentDidCatch(error: Error, info: React.ErrorInfo): void {
        // eslint-disable-next-line no-console -- the technical message is for whoever opens the console; the page shows a plain one
        console.error('[admin-v2] render error', error, info);
    }

    override render(): React.ReactNode {
        if (this.state.error) {
            return (
                <div className="flex min-h-screen items-center justify-center bg-[hsl(var(--v2-surface-1))] p-6">
                    <div className="max-w-md rounded-[var(--v2-radius-lg)] border border-[hsl(var(--v2-border))] bg-[hsl(var(--v2-surface-0))] p-6 text-center shadow-[var(--v2-shadow-md)]">
                        <AlertTriangle className="mx-auto mb-3 size-8 text-[hsl(var(--v2-destructive-fg))]" />
                        <h2 className="text-base font-semibold text-[hsl(var(--v2-fg))]">This page couldn’t load</h2>
                        {/* The technical message goes to the console; the page shows a plain one. */}
                        <p className="mt-2 text-sm text-[hsl(var(--v2-fg-muted))]">
                            Reload it, or go back to the dashboard.
                        </p>
                        <div className="mt-4 flex justify-center gap-2">
                            <Button
                                variant="outline"
                                onClick={() => {
                                    window.location.assign('/dashboard/v2');
                                }}
                            >
                                Back to the dashboard
                            </Button>
                            <Button
                                onClick={() => {
                                    window.location.reload();
                                }}
                            >
                                Reload page
                            </Button>
                        </div>
                    </div>
                </div>
            );
        }
        return this.props.children;
    }
}
