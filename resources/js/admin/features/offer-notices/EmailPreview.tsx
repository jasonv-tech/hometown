import type { ReactElement } from 'react';
import * as React from 'react';
import { Monitor, Smartphone } from 'lucide-react';
import { Skeleton } from '@/admin/ui/skeleton';
import { cn } from '@/admin/lib/cn';

export type Device = 'desktop' | 'phone';

export function DeviceToggle({ value, onChange }: { value: Device; onChange: (d: Device) => void }): ReactElement {
    const options: { id: Device; label: string; icon: typeof Monitor }[] = [
        { id: 'desktop', label: 'Computer', icon: Monitor },
        { id: 'phone', label: 'Phone', icon: Smartphone },
    ];
    return (
        <div
            role="group"
            aria-label="Show as"
            className="hidden shrink-0 rounded-[var(--v2-radius-md)] border border-[hsl(var(--v2-border))] bg-[hsl(var(--v2-surface-2))] p-0.5 sm:inline-flex"
        >
            {options.map(({ id, label, icon: Icon }) => (
                <button
                    key={id}
                    type="button"
                    aria-pressed={value === id}
                    onClick={() => {
                        onChange(id);
                    }}
                    className={cn(
                        'inline-flex h-7 items-center gap-1.5 rounded-[calc(var(--v2-radius-md)-2px)] px-2.5 text-xs font-medium transition-colors',
                        value === id
                            ? 'bg-[hsl(var(--v2-surface-1))] text-[hsl(var(--v2-fg))] shadow-[var(--v2-shadow-xs)]'
                            : 'text-[hsl(var(--v2-fg-muted))] hover:text-[hsl(var(--v2-fg))]',
                    )}
                >
                    <Icon className="size-3.5" />
                    {label}
                </button>
            ))}
        </div>
    );
}

/**
 * The email in a frame as tall as the email, so the page scrolls and the frame doesn't. Keyed by the email, so a new
 * one starts unmeasured.
 */
export function EmailFrame({ stage, device }: { stage: string; device: Device }): ReactElement {
    // The email has its own dark mode for mail apps; the panel is light, so the frame shows it light.
    const frameRef = React.useRef<HTMLIFrameElement>(null);
    const [height, setHeight] = React.useState(0);

    const measure = React.useCallback(() => {
        const body = frameRef.current?.contentDocument?.body;
        if (body) setHeight(body.scrollHeight);
    }, []);

    React.useEffect(() => {
        const id = requestAnimationFrame(measure);
        window.addEventListener('resize', measure);
        return () => {
            cancelAnimationFrame(id);
            window.removeEventListener('resize', measure);
        };
    }, [device, measure]);

    const phone = device === 'phone';
    return (
        <div className={cn('relative bg-[hsl(var(--v2-surface-2))]', phone && 'px-4 py-8')}>
            {height === 0 ? (
                <div className="absolute inset-0 flex justify-center p-8" aria-hidden>
                    <Skeleton className="h-96 w-full max-w-[600px] bg-[hsl(var(--v2-surface-1))]" />
                </div>
            ) : null}
            <iframe
                ref={frameRef}
                src={`/dashboard/v2/offer-notices/${stage}/html?theme=light`}
                title="The email"
                sandbox="allow-same-origin allow-popups allow-popups-to-escape-sandbox"
                onLoad={measure}
                style={{ height: height || 640 }}
                className={cn(
                    'mx-auto block border-0 transition-opacity',
                    phone
                        ? 'w-[390px] max-w-full rounded-[24px] shadow-[var(--v2-shadow-lg)] ring-1 ring-[hsl(var(--v2-border))]'
                        : 'w-full',
                    height === 0 && 'opacity-0',
                )}
            />
        </div>
    );
}
