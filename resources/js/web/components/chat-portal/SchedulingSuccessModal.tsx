import { useEffect, type ReactElement } from 'react';
import { Building2, Calendar, MessageCircle, X } from 'lucide-react';

const ROW =
    'flex w-full items-center justify-center gap-2 rounded-lg px-4 py-2.5 text-xs font-medium transition sm:py-3 sm:text-sm';
const ROW_ICON = 'h-3.5 w-3.5 flex-shrink-0 sm:h-4 sm:w-4';

function shareWebsite(): void {
    const shareUrl = window.location.origin;
    const copy = (): Promise<void> => navigator.clipboard.writeText(shareUrl);
    if ('share' in navigator) {
        navigator
            .share({
                title: 'Hometown Workforce',
                text: 'Check out Hometown Workforce - supporting local Mom and Pop businesses!',
                url: shareUrl,
            })
            .catch(copy)
            .catch(() => undefined);
        return;
    }
    copy().catch(() => undefined);
}

function NextSteps({
    appointmentId,
    contractorThreadId,
}: {
    appointmentId: number | null;
    contractorThreadId: string | null;
}): ReactElement {
    return (
        <div className="space-y-2.5 sm:space-y-3">
            {contractorThreadId && (
                <a
                    href={`/portal/chat?thread=${contractorThreadId}`}
                    className={`${ROW} bg-primary text-primary-foreground hover:bg-[#D3AA2C]`}
                >
                    <MessageCircle className={ROW_ICON} />
                    <span className="truncate">Chat with your contractor</span>
                </a>
            )}
            {appointmentId ? (
                <a
                    href={`/portal/client/appointments/${String(appointmentId)}`}
                    className={`${ROW} border-2 border-primary text-foreground hover:bg-muted`}
                >
                    <Calendar className={ROW_ICON} />
                    <span className="truncate">View appointment details</span>
                </a>
            ) : null}
        </div>
    );
}

function SpreadTheWord(): ReactElement {
    return (
        <div className="space-y-2.5 sm:space-y-3">
            <a
                href="https://x.com/HTWorkforce"
                target="_blank"
                rel="noopener noreferrer"
                className={`${ROW} bg-foreground text-background hover:bg-foreground/90`}
            >
                <svg className={ROW_ICON} fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z" />
                </svg>
                <span className="truncate">Join our fight to save middle America</span>
            </a>
            <a href="/portal/contractor/signup" className={`${ROW} bg-muted text-foreground hover:bg-muted/80`}>
                <Building2 className={ROW_ICON} />
                <span className="truncate">Turn your skills into a business</span>
            </a>
            <button
                type="button"
                onClick={shareWebsite}
                className={`${ROW} border-2 border-border text-muted-foreground hover:border-primary hover:bg-muted`}
                aria-label="Share with a friend"
            >
                <svg className={ROW_ICON} fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                    <path
                        strokeLinecap="round"
                        strokeLinejoin="round"
                        strokeWidth={2}
                        d="M8.684 13.342C8.886 12.938 9 12.482 9 12c0-.482-.114-.938-.316-1.342m0 2.684a3 3 0 110-2.684m0 2.684l6.632 3.316m-6.632-6l6.632-3.316m0 0a3 3 0 105.367-2.684 3 3 0 00-5.367 2.684zm0 9.316a3 3 0 105.368 2.684 3 3 0 00-5.368-2.684z"
                    />
                </svg>
                <span className="truncate">Share with a friend</span>
            </button>
        </div>
    );
}

/** Shown once per booking, the moment the assistant books the visit. */
export default function SchedulingSuccessModal({
    appointmentId,
    contractorThreadId,
    onClose,
}: {
    appointmentId: number | null;
    contractorThreadId: string | null;
    onClose: () => void;
}): ReactElement {
    useEffect(() => {
        const handleKeyDown = (e: KeyboardEvent) => {
            if (e.key === 'Escape') onClose();
        };
        document.addEventListener('keydown', handleKeyDown);
        return () => {
            document.removeEventListener('keydown', handleKeyDown);
        };
    }, [onClose]);

    return (
        <div
            className="fixed inset-0 z-50 flex items-center justify-center bg-black/60 px-4 py-4 sm:py-8"
            role="dialog"
            aria-modal="true"
            aria-label="Scheduling success"
        >
            <div className="relative max-h-[90vh] w-full max-w-md animate-in overflow-y-auto rounded-xl border border-border bg-card shadow-md duration-300 fade-in zoom-in sm:rounded-2xl">
                <button
                    type="button"
                    onClick={onClose}
                    className="absolute top-3 right-3 z-10 flex h-8 w-8 items-center justify-center rounded-full text-muted-foreground transition hover:bg-muted hover:text-foreground sm:top-4 sm:right-4"
                    aria-label="Close"
                >
                    <X className="h-5 w-5" />
                </button>
                <div className="p-6 text-center sm:p-8">
                    <div className="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-full bg-muted sm:mb-6 sm:h-16 sm:w-16">
                        <svg
                            className="h-7 w-7 text-foreground sm:h-8 sm:w-8"
                            fill="none"
                            viewBox="0 0 24 24"
                            stroke="currentColor"
                            aria-hidden="true"
                        >
                            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2.5} d="M5 13l4 4L19 7" />
                        </svg>
                    </div>
                    <h3 className="mb-2 px-2 text-xl font-bold text-foreground sm:mb-3 sm:text-2xl">
                        Service Scheduled!
                    </h3>
                    <p className="mb-5 px-2 text-sm leading-relaxed text-muted-foreground sm:mb-6 sm:text-base">
                        Many thanks for the service you scheduled! Without you, we wouldn&apos;t have any jobs to
                        support the Mom and Pop businesses in your area.
                    </p>
                    <div className="my-5 border-t border-border sm:my-6" />
                    <NextSteps appointmentId={appointmentId} contractorThreadId={contractorThreadId} />
                    <div className="my-5 border-t border-border sm:my-6" />
                    <SpreadTheWord />
                </div>
            </div>
        </div>
    );
}
