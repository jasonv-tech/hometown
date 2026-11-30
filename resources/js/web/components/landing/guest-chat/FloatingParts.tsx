import type { ReactElement, RefObject } from 'react';
import { MessageCircle, MessageSquare, Star, X } from 'lucide-react';
import { REVIEW_SUMMARY } from '@/data/reviewsData';
import type { GuestChatGate } from './useGuestChatGate';

export function DrawerHeader({ gate, onClose }: { gate: GuestChatGate; onClose: () => void }): ReactElement {
    return (
        <div className="relative flex shrink-0 items-center justify-between border-b border-border bg-background px-4 pt-4 pb-3 sm:rounded-t-3xl sm:pt-3">
            <div className="flex items-center gap-3">
                <div className="relative h-10 w-10 shrink-0 overflow-hidden rounded-full bg-primary">
                    <div className="flex h-full w-full items-center justify-center text-primary-foreground">
                        <MessageSquare className="h-5 w-5" aria-hidden="true" />
                    </div>
                </div>
                <div className="min-w-0">
                    <p className="truncate text-sm font-semibold text-foreground">Homie · scheduling</p>
                    <button
                        type="button"
                        onClick={() => {
                            gate.setShowReviewsModal(true);
                        }}
                        className="flex items-center gap-1 text-xs text-muted-foreground hover:text-foreground"
                    >
                        <Star className="h-3 w-3 text-primary" aria-hidden="true" />
                        <span>
                            {REVIEW_SUMMARY.rating} · {REVIEW_SUMMARY.total} reviews
                        </span>
                    </button>
                </div>
            </div>
            <button
                type="button"
                onClick={onClose}
                className="rounded-full p-2 text-muted-foreground transition-colors hover:bg-muted hover:text-foreground"
                aria-label="Close chat"
            >
                <X className="h-5 w-5" aria-hidden="true" />
            </button>
        </div>
    );
}

export function Trigger({
    triggerRef,
    isOpen,
    hidden,
    showTooltip,
    onToggle,
}: {
    triggerRef: RefObject<HTMLButtonElement>;
    isOpen: boolean;
    hidden: boolean;
    showTooltip: boolean;
    onToggle: () => void;
}): ReactElement {
    return (
        <div
            className={`fixed right-5 bottom-5 z-40 flex flex-col items-end gap-3 transition-opacity duration-300 sm:right-6 sm:bottom-6 ${
                hidden && !isOpen ? 'pointer-events-none opacity-0' : 'opacity-100'
            }`}
        >
            {showTooltip && !isOpen && !hidden && (
                <button
                    type="button"
                    onClick={onToggle}
                    className="group animate-slideUp max-w-[280px] rounded-2xl border border-border bg-card px-4 py-3 text-left shadow-xl"
                >
                    <p className="text-xs font-semibold text-foreground">📸 Take a photo, describe what you need</p>
                    <p className="mt-0.5 text-xs text-muted-foreground">Get a price range and open times.</p>
                    <span className="mt-2 inline-flex items-center gap-1 text-[11px] font-semibold tracking-wider text-foreground/70 uppercase">
                        Schedule with Homie →
                    </span>
                </button>
            )}
            <button
                ref={triggerRef}
                type="button"
                onClick={onToggle}
                aria-label={isOpen ? 'Close Homie chat' : 'Open Homie scheduling chat'}
                aria-expanded={isOpen}
                className="relative flex h-14 w-14 items-center justify-center rounded-full bg-primary text-primary-foreground shadow-md transition-transform sm:h-16 sm:w-16"
            >
                {isOpen ? (
                    <X className="h-6 w-6" aria-hidden="true" />
                ) : (
                    <MessageCircle className="h-7 w-7" aria-hidden="true" />
                )}
            </button>
        </div>
    );
}
