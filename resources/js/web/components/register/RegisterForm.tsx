import type { Dispatch, ReactElement, SetStateAction } from 'react';
import { Briefcase, Lock, Mail, Phone, User } from 'lucide-react';
import { BackButton, FormErrors, FormInput, SubmitButton, type FieldErrors, type FormInputProps } from './fields';

export interface RegisterFields {
    first_name: string;
    last_name: string;
    email: string;
    password: string;
    password_confirmation: string;
    phone: string;
    business_name: string;
}

type FieldSpec = Omit<FormInputProps, 'value' | 'onChange' | 'error'> & {
    name: keyof RegisterFields;
    /** The confirmation shows its error on the pro's form only. */
    showsError?: boolean;
};

const FIRST: FieldSpec = {
    name: 'first_name',
    icon: User,
    label: 'First name',
    id: 'reg-fname',
    type: 'text',
    placeholder: 'Jane',
};
const LAST: FieldSpec = {
    name: 'last_name',
    icon: User,
    label: 'Last name',
    id: 'reg-lname',
    type: 'text',
    placeholder: 'Doe',
};
const BUSINESS: FieldSpec = {
    name: 'business_name',
    icon: Briefcase,
    label: 'Business name',
    id: 'reg-business',
    type: 'text',
    placeholder: 'Doe Fencing & Repair',
};
const PHONE: FieldSpec = {
    name: 'phone',
    icon: Phone,
    label: 'Phone',
    id: 'reg-phone',
    type: 'tel',
    placeholder: '+1 (555) 000-0000',
};
const PASSWORD: FieldSpec = {
    name: 'password',
    icon: Lock,
    label: 'Password',
    id: 'reg-pass',
    type: 'password',
    placeholder: 'Min. 8 characters',
};
const CONFIRM: FieldSpec = {
    name: 'password_confirmation',
    icon: Lock,
    label: 'Confirm password',
    id: 'reg-confirm',
    type: 'password',
    placeholder: 'Repeat password',
};
const emailFor = (placeholder: string): FieldSpec => ({
    name: 'email',
    icon: Mail,
    label: 'Email',
    id: 'reg-email',
    type: 'email',
    placeholder,
});

/**
 * Each role's fields, in rows. The pro's business name is not optional: the server requires first_name, last_name,
 * phone and business_name for every contractor. More in docs/internal/audit/RegisterPage.tsx.md.
 */
const ROWS: Record<'pro' | 'customer', FieldSpec[][]> = {
    pro: [
        [FIRST, LAST],
        [BUSINESS],
        [emailFor('contractor@email.com')],
        [PHONE],
        [PASSWORD, { ...CONFIRM, showsError: true }],
    ],
    customer: [[FIRST, LAST], [emailFor('client@email.com')], [PHONE], [PASSWORD, CONFIRM]],
};

const SHOWN = {
    pro: ['first_name', 'last_name', 'business_name', 'email', 'phone', 'password'],
    customer: ['first_name', 'last_name', 'email', 'phone', 'password'],
};

export interface RegisterFormProps {
    role: 'pro' | 'customer';
    formData: RegisterFields;
    setFormData: Dispatch<SetStateAction<RegisterFields>>;
    errors: FieldErrors;
    isLoading: boolean;
    onBack: (() => void) | null;
    onSubmit: () => void;
    /** Shown in place of Back when there is no role step to go back to. */
    loginHref: string | null;
}

function Heading({ role, quiet }: { role: 'pro' | 'customer'; quiet: boolean }): ReactElement {
    const pro = role === 'pro';
    return (
        <div className="mb-4 text-center">
            <h2 className="text-lg font-semibold">{pro ? 'Tell us about your business' : 'Tell us about yourself'}</h2>
            {!quiet && (
                <p className="mt-1 text-sm text-muted-foreground">
                    {pro
                        ? "You'll complete identity, skills, and pricing during onboarding."
                        : "We'll use this to match you with the right contractors."}
                </p>
            )}
        </div>
    );
}

function Actions({
    onBack,
    onSubmit,
    isLoading,
    loginHref,
}: Pick<RegisterFormProps, 'onBack' | 'onSubmit' | 'isLoading' | 'loginHref'>): ReactElement {
    if (onBack) {
        return (
            <div className="flex items-center justify-between pt-3">
                <BackButton onClick={onBack} />
                <SubmitButton onClick={onSubmit} loading={isLoading} />
            </div>
        );
    }
    return (
        <div className="space-y-3 pt-3">
            <SubmitButton onClick={onSubmit} loading={isLoading} block />
            <p className="text-center text-sm text-muted-foreground">
                Already have an account?{' '}
                <a
                    href={loginHref ?? '/login'}
                    className="font-semibold text-foreground transition-colors hover:text-foreground/80"
                >
                    Sign in
                </a>
            </p>
        </div>
    );
}

/** The details step, for a pro or a customer. */
export default function RegisterForm(props: RegisterFormProps): ReactElement {
    const { role, formData, setFormData, errors } = props;
    const input = (spec: FieldSpec) => (
        <FormInput
            key={spec.name}
            {...spec}
            value={formData[spec.name]}
            onChange={(v) => {
                setFormData((p) => ({ ...p, [spec.name]: v }));
            }}
            error={spec.name === 'password_confirmation' && !spec.showsError ? undefined : errors[spec.name]}
        />
    );

    return (
        <>
            <Heading role={role} quiet={role === 'customer' && props.loginHref !== null} />
            {ROWS[role].map((row) => {
                const [only, ...rest] = row;
                return only && rest.length === 0 ? (
                    input(only)
                ) : (
                    <div
                        key={row.map((f) => f.name).join('-')}
                        className={`grid gap-4 ${row[0]?.name === 'password' ? 'grid-cols-1 sm:grid-cols-2' : 'grid-cols-2'}`}
                    >
                        {row.map(input)}
                    </div>
                );
            })}
            <FormErrors errors={errors} shown={SHOWN[role]} />
            <Actions
                onBack={props.onBack}
                onSubmit={props.onSubmit}
                isLoading={props.isLoading}
                loginHref={props.loginHref}
            />
        </>
    );
}
