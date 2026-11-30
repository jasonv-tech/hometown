import type { ReactElement } from 'react';
import React, { useEffect, useRef, useState } from 'react';
import { ClipboardList, Send } from 'lucide-react';

/**
 * Structured info request rendered inline in the chat, from the AI's action="request_info" payload. It renders
 * whatever fields the AI specifies, nothing hard-coded, so one component handles every kind of intake.
 */
interface InfoField {
    key: string;
    label: string;
    type?: 'text' | 'tel' | 'email' | 'number' | 'textarea' | 'select';
    placeholder?: string;
    helper?: string;
    required?: boolean;
    options?: { value: string; label: string }[]; // for select
    autocomplete?: string; // HTML autocomplete attribute, e.g. "street-address"
    pattern?: string; // optional regex pattern for client-side hint
    inputmode?: 'text' | 'numeric' | 'tel' | 'email';
}

export interface InfoRequestPayload {
    headline?: string;
    description?: string;
    /** From the AI's payload: may be missing. */
    fields?: InfoField[];
    submit_label?: string;
    cancel_label?: string;
}

interface Props {
    request: InfoRequestPayload;
    onSubmit: (values: Record<string, string>) => void;
    onCancel?: () => void;
    isLoading?: boolean;
}

const FIELD =
    'block w-full rounded-lg border bg-background px-3 py-2 text-sm outline-none transition-colors focus:ring-2 focus:ring-ring/40 ';

/** "Required", or a pattern the value does not match, per field. */
function errorsOf(fields: InfoField[], values: Record<string, string>): Record<string, string> {
    const next: Record<string, string> = {};
    for (const f of fields) {
        const v = (values[f.key] ?? '').trim();
        if (f.required && !v) next[f.key] = 'Required';
        else if (f.pattern && v && !new RegExp(f.pattern).test(v)) next[f.key] = 'Format looks off';
    }
    return next;
}

interface ControlProps {
    f: InfoField;
    id: string;
    value: string;
    className: string;
    onChange: (value: string) => void;
    onBlur: () => void;
}

/** A text box, a list to pick from, or a line, as the AI asked for. */
function Control({ f, id, value, className, onChange, onBlur }: ControlProps): ReactElement {
    if (f.type === 'textarea') {
        return (
            <textarea
                id={id}
                value={value}
                placeholder={f.placeholder}
                onChange={(e) => {
                    onChange(e.target.value);
                }}
                onBlur={onBlur}
                rows={3}
                className={`${className} resize-none`}
            />
        );
    }
    if (f.type === 'select') {
        return (
            <select
                id={id}
                value={value}
                onChange={(e) => {
                    onChange(e.target.value);
                }}
                onBlur={onBlur}
                className={className}
            >
                <option value="">{f.placeholder ?? 'Choose…'}</option>
                {(f.options ?? []).map((o) => (
                    <option key={o.value} value={o.value}>
                        {o.label}
                    </option>
                ))}
            </select>
        );
    }
    return (
        <input
            id={id}
            type={f.type ?? 'text'}
            value={value}
            placeholder={f.placeholder}
            autoComplete={f.autocomplete}
            inputMode={f.inputmode}
            onChange={(e) => {
                onChange(e.target.value);
            }}
            onBlur={onBlur}
            className={className}
        />
    );
}

function Field({
    f,
    value,
    error,
    onChange,
    onBlur,
}: {
    f: InfoField;
    value: string;
    error: string | undefined;
    onChange: (value: string) => void;
    onBlur: () => void;
}): ReactElement {
    const id = `inforeq-${f.key}`;
    const className =
        FIELD + (error ? 'border-destructive focus:border-destructive' : 'border-border focus:border-primary');
    return (
        <div className="flex flex-col gap-1">
            <label htmlFor={id} className="text-xs font-medium text-foreground">
                {f.label}
                {f.required ? <span className="ml-0.5 text-danger-ink">*</span> : null}
            </label>
            <Control f={f} id={id} value={value} className={className} onChange={onChange} onBlur={onBlur} />
            {f.helper && !error ? <p className="text-[11px] text-muted-foreground">{f.helper}</p> : null}
            {error ? <p className="text-[11px] text-danger-ink">{error}</p> : null}
        </div>
    );
}

/** The first field takes the focus, for mobile thumb-typing convenience. */
function useFocusFirst(formRef: React.RefObject<HTMLFormElement>): void {
    useEffect(() => {
        const t = setTimeout(() => {
            formRef.current?.querySelector<HTMLElement>('input, select, textarea')?.focus();
        }, 80);
        return () => {
            clearTimeout(t);
        };
    }, [formRef]);
}

export default function InfoRequestForm({ request, onSubmit, onCancel, isLoading }: Props): ReactElement | null {
    const fields = request.fields ?? [];
    const [values, setValues] = useState<Record<string, string>>(() =>
        Object.fromEntries(fields.map((f) => [f.key, ''])),
    );
    const [touched, setTouched] = useState<Record<string, boolean>>({});
    const formRef = useRef<HTMLFormElement>(null);
    useFocusFirst(formRef);

    const errors = errorsOf(fields, values);
    const canSubmit = Object.keys(errors).length === 0 && !isLoading;

    const handleSubmit = (e: React.FormEvent): void => {
        e.preventDefault();
        setTouched(Object.fromEntries(fields.map((f) => [f.key, true])));
        if (canSubmit) onSubmit(values);
    };

    if (fields.length === 0) return null;

    return (
        <div className="flex justify-start px-2">
            <div className="flex w-full max-w-[95%] items-start gap-2 sm:max-w-3xl sm:gap-3">
                <div className="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-muted text-foreground/80 sm:h-9 sm:w-9">
                    <ClipboardList className="h-4 w-4 sm:h-[18px] sm:w-[18px]" />
                </div>
                <form
                    ref={formRef}
                    onSubmit={handleSubmit}
                    className="flex-1 overflow-hidden rounded-xl border border-border bg-card shadow-sm"
                >
                    <div className="px-4 pt-4 sm:px-5 sm:pt-5">
                        {request.headline ? (
                            <p className="text-[15px] font-semibold tracking-tight text-foreground">
                                {request.headline}
                            </p>
                        ) : null}
                        {request.description ? (
                            <p className="mt-1 text-[13px] leading-relaxed text-muted-foreground">
                                {request.description}
                            </p>
                        ) : null}
                    </div>
                    <div className="px-4 pt-4 pb-4 sm:px-5 sm:pb-5">
                        <div className="grid grid-cols-1 gap-3 sm:gap-4">
                            {fields.map((f) => (
                                <Field
                                    key={f.key}
                                    f={f}
                                    value={values[f.key] ?? ''}
                                    error={touched[f.key] ? errors[f.key] : undefined}
                                    onChange={(value) => {
                                        setValues((prev) => ({ ...prev, [f.key]: value }));
                                    }}
                                    onBlur={() => {
                                        setTouched((prev) => ({ ...prev, [f.key]: true }));
                                    }}
                                />
                            ))}
                        </div>
                        <Actions request={request} onCancel={onCancel} isLoading={isLoading} canSubmit={canSubmit} />
                    </div>
                </form>
            </div>
        </div>
    );
}

/** Stacks on mobile, inline on desktop. */
function Actions({
    request,
    onCancel,
    isLoading,
    canSubmit,
}: {
    request: InfoRequestPayload;
    onCancel: (() => void) | undefined;
    isLoading: boolean | undefined;
    canSubmit: boolean;
}): ReactElement {
    return (
        <div className="mt-4 flex flex-col-reverse gap-2 sm:flex-row sm:items-center sm:justify-end sm:gap-3">
            {onCancel ? (
                <button
                    type="button"
                    onClick={onCancel}
                    disabled={isLoading}
                    className="rounded-lg border border-border bg-card px-4 py-2 text-sm font-medium text-muted-foreground transition-colors hover:bg-muted/50 disabled:opacity-50"
                >
                    {request.cancel_label ?? 'Cancel'}
                </button>
            ) : null}
            <button
                type="submit"
                disabled={!canSubmit}
                className="inline-flex items-center justify-center gap-1.5 rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-primary-foreground shadow-sm transition-colors hover:bg-[#D3AA2C] disabled:cursor-not-allowed disabled:opacity-60"
            >
                <Send className="h-3.5 w-3.5" />
                {request.submit_label ?? 'Send'}
            </button>
        </div>
    );
}
