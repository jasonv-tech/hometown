import type { ReactElement } from 'react';
interface LoadingStateProps {
    message?: string;
}

export function LoadingState({ message = 'Loading…' }: LoadingStateProps): ReactElement {
    return (
        <div className="flex flex-col items-center justify-center gap-3 py-4">
            <div className="h-8 w-8 animate-spin rounded-full border-2 border-muted border-t-primary" />
            <p className="text-sm text-muted-foreground">{message}</p>
        </div>
    );
}
