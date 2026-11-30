import { useState, type FormEvent, type ReactElement } from 'react';
import { ArrowRight, User, Phone, Mail, type LucideIcon } from 'lucide-react';
import HomieSays from './HomieSays';
import type { OnboardingUser, ScreenProps } from './types';

type FieldName = 'first_name' | 'last_name' | 'phone' | 'email';
type Identity = Record<FieldName, string>;

const FIELDS: {
    name: FieldName;
    label: string;
    icon: LucideIcon;
    type: string;
    placeholder: string;
    hint?: string;
    required: string;
}[] = [
    {
        name: 'first_name',
        label: 'First Name',
        icon: User,
        type: 'text',
        placeholder: 'John',
        required: 'First name is required',
    },
    {
        name: 'last_name',
        label: 'Last Name',
        icon: User,
        type: 'text',
        placeholder: 'Smith',
        required: 'Last name is required',
    },
    {
        name: 'phone',
        label: 'Phone Number',
        icon: Phone,
        type: 'tel',
        placeholder: '(555) 123-4567',
        hint: 'Customers will use this to contact you about jobs',
        required: 'Phone is required',
    },
    {
        name: 'email',
        label: 'Email Address',
        icon: Mail,
        type: 'email',
        placeholder: 'john@example.com',
        required: 'Email is required',
    },
];

function fromAccount(user: OnboardingUser | null): Identity {
    return {
        first_name: user?.first_name ?? '',
        last_name: user?.last_name ?? '',
        phone: user?.phone ?? '',
        email: user?.email ?? '',
    };
}

function IdentityField({
    field,
    value,
    error,
    onChange,
}: {
    field: (typeof FIELDS)[number];
    value: string;
    error: string | undefined;
    onChange: (value: string) => void;
}): ReactElement {
    const Icon = field.icon;
    const id = `identity-${field.name}`;
    return (
        <div>
            <label htmlFor={id} className="mb-2 block text-sm font-medium text-muted-foreground">
                <Icon className="mr-2 inline h-4 w-4" />
                {field.label}
            </label>
            <input
                id={id}
                type={field.type}
                value={value}
                onChange={(e) => {
                    onChange(e.target.value);
                }}
                className="w-full rounded-xl border border-border bg-card px-4 py-3 text-foreground placeholder-muted-foreground transition-colors focus:border-primary focus:outline-none"
                placeholder={field.placeholder}
            />
            {error && <p className="mt-1 text-sm text-red-400">{error}</p>}
            {field.hint && <p className="mt-1 text-xs text-muted-foreground">{field.hint}</p>}
        </div>
    );
}

export default function Screen2Identity({ onNext, user }: ScreenProps): ReactElement {
    const [identity, setIdentity] = useState(() => fromAccount(user));
    const [errors, setErrors] = useState<Partial<Record<FieldName, string>>>({});

    const handleSubmit = (e: FormEvent) => {
        e.preventDefault();
        const missing = Object.fromEntries(
            FIELDS.filter((f) => !identity[f.name].trim()).map((f) => [f.name, f.required]),
        );
        if (Object.keys(missing).length > 0) {
            setErrors(missing);
            return;
        }
        void onNext({ current_screen: 3, ...identity });
    };
    const field = (f: (typeof FIELDS)[number]) => (
        <IdentityField
            key={f.name}
            field={f}
            value={identity[f.name]}
            error={errors[f.name]}
            onChange={(value) => {
                setIdentity({ ...identity, [f.name]: value });
            }}
        />
    );

    return (
        <div className="flex min-h-screen items-center justify-center px-6 py-8">
            <div className="w-full max-w-xl">
                <HomieSays
                    note={
                        <p className="mt-2 text-sm text-muted-foreground">
                            This is how customers will see you on their invoices and appointments.
                        </p>
                    }
                >
                    Let's start with the basics. What should I call you?
                </HomieSays>

                <form onSubmit={handleSubmit} className="space-y-3">
                    <div className="grid grid-cols-1 gap-3 md:grid-cols-2">{FIELDS.slice(0, 2).map(field)}</div>
                    {FIELDS.slice(2).map(field)}
                    <button
                        type="submit"
                        className="flex w-full items-center justify-center space-x-2 rounded-xl bg-portal-accent px-8 py-4 text-lg font-semibold text-portal-accent-fg shadow-sm transition-opacity hover:opacity-90"
                    >
                        <span>Continue</span>
                        <ArrowRight className="h-5 w-5" />
                    </button>
                </form>
            </div>
        </div>
    );
}
