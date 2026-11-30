import { useEffect, useRef, type ComponentType, type ReactElement } from 'react';
import { CheckCircle2 } from 'lucide-react';

export function ContactItem({
    icon: Icon,
    label,
    value,
    href,
}: {
    icon: ComponentType<{ className?: string | undefined }>;
    label: string;
    value: string;
    href?: string;
}): ReactElement {
    const inner = (
        <>
            <span className="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-accent text-accent-foreground">
                <Icon className="h-4 w-4" aria-hidden="true" />
            </span>
            <div>
                <p className="text-xs font-semibold tracking-wider text-muted-foreground uppercase">{label}</p>
                <p className="text-sm font-medium text-foreground">{value}</p>
            </div>
        </>
    );
    return (
        <li>
            {href ? (
                <a
                    href={href}
                    className="flex items-center gap-3 rounded-2xl p-2 transition-colors hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:ring-offset-background focus-visible:outline-none"
                >
                    {inner}
                </a>
            ) : (
                <div className="flex items-center gap-3 p-2">{inner}</div>
            )}
        </li>
    );
}

interface FieldProps {
    id: string;
    label: string;
    name: string;
    type: string;
    required?: boolean;
    autoComplete?: string;
    placeholder?: string;
    defaultValue?: string;
}

export function Field({ id, label, name, type, required, autoComplete, placeholder, defaultValue }: FieldProps): ReactElement {
    return (
        <div>
            <label htmlFor={id} className="block text-sm font-medium text-foreground">
                {label}
            </label>
            <input
                id={id}
                name={name}
                type={type}
                required={required}
                autoComplete={autoComplete}
                placeholder={placeholder}
                defaultValue={defaultValue}
                className="mt-2 block w-full rounded-xl border border-border bg-background px-4 py-3 text-sm text-foreground placeholder:text-muted-foreground focus:border-ring focus:ring-2 focus:ring-ring focus:outline-none"
            />
        </div>
    );
}

export function SuccessState({ signedIn, onReset }: { signedIn: boolean; onReset: () => void }): ReactElement {
    const headingRef = useRef<HTMLHeadingElement>(null);
    // The button that sent it is gone; the answer takes the focus, so a screen reader reads it.
    useEffect(() => {
        headingRef.current?.focus({ preventScroll: true });
    }, []);

    return (
        <div className="flex flex-col items-center gap-4 py-6 text-center">
            <span className="inline-flex h-12 w-12 items-center justify-center rounded-full bg-accent text-accent-foreground">
                <CheckCircle2 className="h-6 w-6" aria-hidden="true" />
            </span>
            <h3
                ref={headingRef}
                tabIndex={-1}
                className="text-2xl font-semibold tracking-tight text-foreground focus:outline-none"
            >
                Your message is with our team.
            </h3>
            <p className="max-w-sm text-sm leading-6 text-muted-foreground">
                {signedIn ? 'We’ll answer in Support in your account and email you when we do.' : 'We reply by email.'}{' '}
                If it&rsquo;s urgent, call us at (601) 385-1449.
            </p>
            <button
                type="button"
                onClick={onReset}
                className="mt-2 inline-flex items-center gap-2 rounded-full border border-border px-5 py-2.5 text-sm font-medium text-foreground transition-colors hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:ring-offset-background focus-visible:outline-none"
            >
                Send another
            </button>
        </div>
    );
}
