import { useEffect, useRef, useState, useSyncExternalStore, type ReactElement } from 'react';
import { X, Camera } from 'lucide-react';

const DESKTOP = 1024;

const KEYFRAMES = `
@keyframes bubble-pop-in {
  0% {
    opacity: 0;
    transform: scale(0) translateY(8px);
  }
  50% {
    transform: scale(1.15) translateY(-4px);
  }
  100% {
    opacity: 1;
    transform: scale(1) translateY(0);
  }
}

@keyframes bubble-pop-out {
  0% {
    opacity: 1;
    transform: scale(1) translateY(0);
  }
  50% {
    transform: scale(1.1) translateY(-4px);
  }
  100% {
    opacity: 0;
    transform: scale(0) translateY(8px);
  }
}
`;

function subscribeResize(onChange: () => void): () => void {
    window.addEventListener('resize', onChange);
    return () => {
        window.removeEventListener('resize', onChange);
    };
}

/** True on screens wide enough for the hint; phones never show it. */
function useDesktop(): boolean {
    return useSyncExternalStore(
        subscribeResize,
        () => window.innerWidth >= DESKTOP,
        () => false,
    );
}

/**
 * Pops in shortly after `show`, and follows it back out so the parent can hide it again. It leaves when the X is
 * clicked or the parent sets `closingHint`, and tells the parent once its animation is over.
 */
function useHintLife(show: boolean, closingHint: boolean, onDismiss: () => void) {
    const [appeared, setAppeared] = useState(false);
    const [closing, setClosing] = useState(false);
    const dismissRef = useRef(onDismiss);
    useEffect(() => {
        dismissRef.current = onDismiss;
    });

    useEffect(() => {
        if (!show) return undefined;
        const t = setTimeout(() => {
            setAppeared(true);
        }, 50);
        // No auto-close: the person clicks X to dismiss.
        return () => {
            clearTimeout(t);
            setAppeared(false);
            setClosing(false);
        };
    }, [show]);

    const leaving = closing || closingHint;
    useEffect(() => {
        if (!leaving) return undefined;
        const t = setTimeout(() => {
            // Session storage for the cooldown: it resets on reload.
            sessionStorage.setItem('homie_hint_dismissed_at', Date.now().toString());
            dismissRef.current();
        }, 400);
        return () => {
            clearTimeout(t);
        };
    }, [leaving]);

    return {
        appeared,
        shown: appeared && !leaving,
        close: () => {
            setClosing(true);
        },
    };
}

export default function ImageHintPopup({
    show,
    onDismiss,
    closingHint = false,
}: {
    show: boolean;
    onDismiss: () => void;
    closingHint?: boolean | undefined;
}): ReactElement | null {
    const desktop = useDesktop();
    const { appeared, shown, close } = useHintLife(show, closingHint, onDismiss);
    if (!desktop || (!show && !appeared)) return null;

    return (
        <>
            <style>{KEYFRAMES}</style>
            <div
                // Above the button.
                className="pointer-events-auto absolute bottom-full left-0 z-50 mb-3 w-64 sm:w-72"
                style={{
                    transformOrigin: 'bottom left',
                    animation: shown
                        ? 'bubble-pop-in 0.6s cubic-bezier(0.34, 1.56, 0.64, 1) forwards'
                        : 'bubble-pop-out 0.4s ease-in forwards',
                }}
            >
                {/* Card */}
                <div className="relative rounded-2xl border border-border bg-popover p-4 text-popover-foreground shadow-[var(--surface-highlight),var(--shadow-pop)]">
                    {/* Close */}
                    <button
                        type="button"
                        aria-label="Close the hint"
                        onClick={close}
                        className="absolute top-2.5 right-2.5 rounded-full p-0.5 text-muted-foreground transition-colors hover:bg-muted hover:text-foreground"
                    >
                        <X className="h-3.5 w-3.5" />
                    </button>

                    {/* Body */}
                    <div className="flex items-start gap-3 pr-3">
                        <div className="flex h-8 w-8 flex-shrink-0 items-center justify-center rounded-xl bg-primary shadow-[inset_0_1px_0_rgb(255_255_255/0.2)]">
                            <Camera className="h-4 w-4 text-primary-foreground" />
                        </div>
                        <p className="text-sm leading-snug text-muted-foreground">
                            <span className="font-semibold text-foreground">Take a picture of your problem!</span>In
                            seconds, get an estimated price &amp; available start times.
                        </p>
                    </div>
                </div>

                {/* The arrow, pointing down at the button. */}
                <div className="absolute -bottom-1.5 left-5 h-1.5 w-3 overflow-visible">
                    <div
                        className="h-3 w-3 rotate-45 border-r border-b border-border bg-popover/95"
                        style={{ boxShadow: '2px 2px 4px rgba(0,0,0,0.06)' }}
                    />
                </div>
            </div>
        </>
    );
}
