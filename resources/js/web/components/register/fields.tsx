import type { ReactElement } from 'react';
import { ArrowLeft, ArrowRight, type LucideIcon } from 'lucide-react';

/** The server's validation errors, by field, plus `general` for one that belongs to none. */
export type FieldErrors = Record<string, string | string[] | undefined>;

function firstOf(error: string | string[] | undefined): string | undefined {
    return Array.isArray(error) ? error[0] : error;
}

/**
 * Anything the server complained about that no field on this form can show. The contractor form asked for an email and
 * a password while the server required four more fields. More in docs/internal/audit/RegisterPage.tsx.md.
 */
export function FormErrors({ errors, shown }: { errors: FieldErrors; shown: string[] }): ReactElement | null {
    const leftovers = Object.entries(errors)
        .filter(([key]) => key !== 'general' && !shown.includes(key))
        .map(([, value]) => firstOf(value));
    const messages = [firstOf(errors['general']), ...leftovers].filter((m): m is string => Boolean(m));
    if (messages.length === 0) return null;

    return (
        <div role="alert" className="rounded-lg border border-destructive/30 bg-destructive/5 px-3 py-2">
            {messages.map((m) => (
                <p key={m} className="text-center text-sm text-destructive">
                    {m}
                </p>
            ))}
        </div>
    );
}

export interface FormInputProps {
    icon: LucideIcon;
    label: string;
    id: string;
    type: string;
    value: string;
    onChange: (v: string) => void;
    placeholder: string;
    error?: string | string[] | undefined;
}

export function FormInput({
    icon: Icon,
    label,
    id,
    type,
    value,
    onChange,
    placeholder,
    error,
}: FormInputProps): ReactElement {
    const message = firstOf(error);
    return (
        <div>
            <label htmlFor={id} className="mb-1.5 block text-sm font-medium">
                {label}
            </label>
            <div className="relative">
                <div className="absolute top-1/2 left-3 -translate-y-1/2 text-muted-foreground">
                    <Icon className="h-4 w-4" />
                </div>
                <input
                    id={id}
                    type={type}
                    value={value}
                    onChange={(e) => {
                        onChange(e.target.value);
                    }}
                    className={`w-full border bg-muted ${message ? 'border-destructive' : 'border-border'} rounded-lg py-2.5 pr-3 pl-10 text-sm transition-all placeholder:text-muted-foreground/60 focus:border-primary focus:ring-2 focus:ring-ring/20 focus:outline-none`}
                    placeholder={placeholder}
                    required
                />
            </div>
            {message && <p className="mt-1 text-xs text-destructive">{message}</p>}
        </div>
    );
}

export function BackButton({ onClick }: { onClick: () => void }): ReactElement {
    return (
        <button
            type="button"
            onClick={onClick}
            className="inline-flex items-center gap-1.5 text-sm text-muted-foreground transition-all hover:text-foreground"
        >
            <ArrowLeft className="h-4 w-4" />
            <span>Back</span>
        </button>
    );
}

export function SubmitButton({
    onClick,
    loading,
    block = false,
}: {
    onClick: () => void;
    loading: boolean;
    /** Full width, for a form with no Back button beside it. */
    block?: boolean;
}): ReactElement {
    return (
        <button
            type="button"
            onClick={onClick}
            disabled={loading}
            className={`${block ? 'flex w-full' : 'inline-flex'} items-center justify-center gap-2 rounded-lg bg-primary px-5 py-2.5 text-sm font-semibold text-primary-foreground transition-all hover:bg-[#D3AA2C] disabled:cursor-not-allowed disabled:opacity-50`}
        >
            <span>{loading ? 'Creating…' : 'Create account'}</span>
            {!loading && <ArrowRight className="h-4 w-4" />}
        </button>
    );
}

export function RoleCard({
    icon: Icon,
    title,
    description,
    selected,
    onClick,
}: {
    icon: LucideIcon;
    title: string;
    description: string;
    selected: boolean;
    onClick: () => void;
}): ReactElement {
    return (
        <button
            type="button"
            aria-pressed={selected}
            onClick={onClick}
            className={`rounded-xl border-2 p-5 text-left transition-all ${
                selected ? 'border-primary bg-muted' : 'border-border bg-muted hover:border-foreground/25'
            }`}
        >
            <div className={`mb-3 ${selected ? 'text-foreground' : 'text-muted-foreground'}`}>
                <Icon className="h-8 w-8" />
            </div>
            <h3 className="text-sm font-semibold">{title}</h3>
            <p className="mt-0.5 text-xs text-muted-foreground">{description}</p>
        </button>
    );
}
