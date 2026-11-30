import { Fragment, useState, type CSSProperties, type ReactElement } from 'react';
import { Briefcase, Users, ArrowRight, Check, AlertTriangle } from 'lucide-react';
import MigrationLoader from '@/components/MigrationLoader';
import { BrandLogo } from '@/components/shared/BrandLogo';
import { brandStyle } from '@/lib/brandColor';
import { RoleCard } from '@/web/components/register/fields';
import GoogleSignUp from '@/web/components/register/GoogleSignUp';
import RegisterForm, { type RegisterFields, type RegisterFormProps } from '@/web/components/register/RegisterForm';
import { inviteOnPage, useRegistration, type RegistrationInvite } from '@/web/components/register/useRegistration';

function Steps({ step, isContractor }: { step: number; isContractor: boolean | null }): ReactElement {
    const steps = [
        { id: 1, label: 'Choose role' },
        { id: 2, label: isContractor ? 'Your business' : 'Your info' },
    ];
    return (
        <div className="mb-6">
            <div className="flex items-center">
                {steps.map((s, idx) => (
                    <Fragment key={s.id}>
                        <div
                            className={`flex h-8 w-8 items-center justify-center rounded-full text-sm font-medium transition-all ${
                                step >= s.id ? 'bg-primary text-primary-foreground' : 'bg-muted text-muted-foreground'
                            }`}
                        >
                            {step > s.id ? <Check className="h-4 w-4" /> : s.id}
                        </div>
                        {idx < steps.length - 1 && (
                            <div className={`mx-3 h-px flex-1 ${step > s.id ? 'bg-primary' : 'bg-border'}`} />
                        )}
                    </Fragment>
                ))}
            </div>
            <div className="mt-1.5 flex justify-between">
                {steps.map((s) => (
                    <span key={s.id} className="text-xs text-muted-foreground">
                        {s.label}
                    </span>
                ))}
            </div>
        </div>
    );
}

function Welcome({ invite }: { invite: RegistrationInvite | null }): ReactElement {
    // Sent here by an invite link that matched nothing.
    const inviteInvalid = new URLSearchParams(window.location.search).get('invite_invalid') === '1';
    return (
        <div className="mb-6 text-center">
            <a href="/" className="mb-5 inline-block">
                <BrandLogo className="mx-auto h-14 w-auto md:h-16" />
            </a>
            <h1 className="text-2xl font-semibold tracking-tight">Create your account</h1>
            {inviteInvalid ? (
                // A warning, and nothing under it that says the invite still stands.
                <p
                    role="status"
                    className="mx-auto mt-4 flex max-w-sm items-start gap-2 rounded-lg border border-border bg-muted px-3 py-2.5 text-left text-sm text-orange-700 dark:border-amber-500/40 dark:bg-muted dark:text-amber-100"
                >
                    <AlertTriangle className="mt-0.5 h-4 w-4 shrink-0" aria-hidden="true" />
                    That invite link isn’t valid anymore. You can still create an account here.
                </p>
            ) : (
                <p className="mt-1 text-sm text-muted-foreground">
                    {invite?.kind === 'client' && invite.company_name
                        ? `${invite.company_name} invited you. Sign up to see their quotes, appointments, and invoices.`
                        : 'Two steps: your role, then your details.'}
                </p>
            )}
        </div>
    );
}

function RoleStep({
    isContractor,
    setIsContractor,
    onContinue,
}: {
    isContractor: boolean | null;
    setIsContractor: (pro: boolean) => void;
    onContinue: () => void;
}): ReactElement {
    return (
        <div className="space-y-5">
            <div className="mb-2 text-center">
                <h2 className="text-lg font-semibold">How will you use the platform?</h2>
            </div>
            <div className="grid grid-cols-2 gap-4">
                <RoleCard
                    icon={Briefcase}
                    title="Pro"
                    description="I do home service work"
                    selected={isContractor === true}
                    onClick={() => {
                        setIsContractor(true);
                    }}
                />
                <RoleCard
                    icon={Users}
                    title="Customer"
                    description="I need work done at home"
                    selected={isContractor === false}
                    onClick={() => {
                        setIsContractor(false);
                    }}
                />
            </div>
            {/* Right under the cards: it continues with the role picked, apart from Google. */}
            <button
                type="button"
                onClick={onContinue}
                disabled={isContractor === null}
                // The sign-in button's 40 px, so the two pages' main buttons match.
                className="flex w-full items-center justify-center gap-2 rounded-lg bg-primary px-5 py-2.5 text-sm font-semibold text-primary-foreground transition-all hover:bg-[#D3AA2C] disabled:cursor-not-allowed disabled:opacity-50"
            >
                <span>Continue</span>
                <ArrowRight className="h-4 w-4" />
            </button>
            <GoogleSignUp />
        </div>
    );
}

/** An invited customer sees the pro's brand color. */
function inviteStyle(clientInvite: RegistrationInvite | null): CSSProperties | undefined {
    return clientInvite ? brandStyle(clientInvite.brand_color) : undefined;
}

/** An invitation sets the role: a pro's customer is a customer, a contractor's invite is a pro. */
function roleOf(invite: RegistrationInvite | null): boolean | null {
    return invite ? invite.kind !== 'client' : null;
}

/** The form starts with what the invitation already knows. */
function blankFields(invite: RegistrationInvite | null): RegisterFields {
    return {
        first_name: invite?.first_name ?? '',
        last_name: '',
        email: invite?.email ?? '',
        password: '',
        password_confirmation: '',
        phone: '',
        business_name: '',
    };
}

/** An invited customer who already has an account signs in and lands back on the invitation. */
function loginFor(clientInvite: RegistrationInvite | null): string | null {
    return clientInvite ? `/login?return_to=${encodeURIComponent(`/hub/invite/${clientInvite.code}`)}` : null;
}

function DetailsStep(props: RegisterFormProps): ReactElement {
    return (
        <div className="space-y-4">
            <RegisterForm {...props} />
            {/* The support page has the address, so the site writes it in one place. */}
            <p className="pt-1 text-center text-xs text-muted-foreground">
                Questions?{' '}
                <a href="/support" className="text-foreground transition-all hover:text-foreground/80">
                    Write to our team
                </a>
            </p>
        </div>
    );
}

export default function RegisterPage(): ReactElement {
    const [invite] = useState(inviteOnPage);
    // A customer invited by a pro signs up as a customer: no role to pick, so the invitation cannot be dropped by tapping "Pro".
    const clientInvite = invite?.kind === 'client' ? invite : null;
    const [step, setStep] = useState(clientInvite ? 2 : 1);
    const [isContractor, setIsContractor] = useState<boolean | null>(() => roleOf(invite));
    const [formData, setFormData] = useState(() => blankFields(invite));
    const signup = useRegistration(invite);
    const backToRoles = (): void => {
        setStep(1);
    };

    return (
        <div
            className="flex min-h-screen items-start justify-center bg-background px-4 pt-14 pb-12 text-foreground"
            style={inviteStyle(clientInvite)}
        >
            <MigrationLoader isVisible={signup.isMigrating} />
            <div className="w-full max-w-lg">
                <Welcome invite={invite} />
                {!clientInvite && <Steps step={step} isContractor={isContractor} />}
                <div className="rounded-xl border border-border bg-card p-6 shadow-sm">
                    {step === 1 && (
                        <RoleStep
                            isContractor={isContractor}
                            setIsContractor={setIsContractor}
                            onContinue={() => {
                                if (isContractor !== null) setStep(2);
                            }}
                        />
                    )}
                    {step === 2 && (
                        <DetailsStep
                            role={isContractor ? 'pro' : 'customer'}
                            formData={formData}
                            setFormData={setFormData}
                            errors={signup.errors}
                            isLoading={signup.isLoading}
                            onBack={isContractor || !clientInvite ? backToRoles : null}
                            onSubmit={() => void signup.register(formData, isContractor)}
                            loginHref={loginFor(clientInvite)}
                        />
                    )}
                </div>
                <p className="mt-5 text-center">
                    <a href="/" className="text-xs text-muted-foreground transition-all hover:text-foreground">
                        Back to home
                    </a>
                </p>
            </div>
        </div>
    );
}
