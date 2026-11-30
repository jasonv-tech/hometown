import type { ReactElement } from 'react';
import * as React from 'react';
import { Head, useForm } from '@inertiajs/react';
import { toast } from 'sonner';
import { Shell } from '@/admin/layouts/shell';
import { Card, CardHeader, CardTitle, CardContent, CardDescription } from '@/admin/ui/card';
import { Input } from '@/admin/ui/input';
import { Label } from '@/admin/ui/label';
import { Button } from '@/admin/ui/button';
import { Select } from '@/admin/ui/select';
import { maskPhone } from '@/lib/phone';
import { formatPhone } from '@/admin/lib/formatters';

function PasswordForm(): ReactElement {
    const { data, setData, processing, errors, patch, reset } = useForm({
        current_password: '',
        password: '',
        password_confirmation: '',
    });

    const submit = (e: React.FormEvent): void => {
        e.preventDefault();
        patch('/dashboard/v2/profile/password', {
            preserveScroll: true,
            onSuccess: () => {
                reset();
                toast.success('Password updated');
            },
            onError: () => toast.error('Check your password and try again'),
        });
    };

    return (
        <Card>
            <CardHeader>
                <CardTitle>Change password</CardTitle>
                <CardDescription>You stay signed in on this device.</CardDescription>
            </CardHeader>
            <CardContent>
                {/* The three fields in a row, and the button under them on the right, as in the card above. */}
                <form onSubmit={submit} className="grid grid-cols-1 gap-4 md:grid-cols-3">
                    <div>
                        <Label htmlFor="current_password">Current password</Label>
                        <Input
                            id="current_password"
                            type="password"
                            value={data.current_password}
                            onChange={(e) => {
                                setData('current_password', e.target.value);
                            }}
                            autoComplete="current-password"
                        />
                        {errors.current_password ? (
                            <p className="mt-1 text-xs text-[hsl(var(--v2-destructive-fg))]">
                                {errors.current_password}
                            </p>
                        ) : null}
                    </div>
                    <div>
                        <Label htmlFor="password">New password</Label>
                        <Input
                            id="password"
                            type="password"
                            value={data.password}
                            onChange={(e) => {
                                setData('password', e.target.value);
                            }}
                            autoComplete="new-password"
                        />
                        {errors.password ? (
                            <p className="mt-1 text-xs text-[hsl(var(--v2-destructive-fg))]">{errors.password}</p>
                        ) : null}
                    </div>
                    <div>
                        <Label htmlFor="password_confirmation">Confirm new password</Label>
                        <Input
                            id="password_confirmation"
                            type="password"
                            value={data.password_confirmation}
                            onChange={(e) => {
                                setData('password_confirmation', e.target.value);
                            }}
                            autoComplete="new-password"
                        />
                    </div>
                    <div className="flex justify-end border-t border-[hsl(var(--v2-border))] pt-4 md:col-span-3">
                        <Button type="submit" loading={processing}>
                            Update password
                        </Button>
                    </div>
                </form>
            </CardContent>
        </Card>
    );
}

interface Props {
    user: {
        id: number;
        first_name: string;
        last_name: string;
        email: string;
        phone: string | null;
        language: string | null;
    };
}

/** English or Spanish; a language set elsewhere still shows, so saving keeps it. */
function LanguageField({ value, onChange }: { value: string; onChange: (language: string) => void }): ReactElement {
    return (
        <div className="space-y-3">
            <div>
                <Label htmlFor="language">Language</Label>
                <Select
                    id="language"
                    value={value}
                    onChange={(e) => {
                        onChange(e.target.value);
                    }}
                >
                    {['en', 'es'].includes(value) ? null : <option value={value}>{value}</option>}
                    <option value="en">English</option>
                    <option value="es">Español</option>
                </Select>
            </div>
        </div>
    );
}

function DetailsForm({ user }: Props): ReactElement {
    const { data, setData, patch, processing } = useForm({
        first_name: user.first_name,
        last_name: user.last_name,
        phone: formatPhone(user.phone),
        language: user.language ?? 'en',
    });

    const submit = (e: React.FormEvent): void => {
        e.preventDefault();
        patch('/dashboard/v2/profile', {
            preserveScroll: true,
            onSuccess: () => toast.success('Profile saved'),
            onError: () => toast.error('We couldn’t save the profile. Try again.'),
        });
    };

    return (
        <form onSubmit={submit}>
            <Card>
                <CardHeader>
                    <CardTitle>Your details</CardTitle>
                    {/* The panel writes every time in Central Time, where the jobs are: a time zone of one's own changed nothing. */}
                    <CardDescription>
                        How you appear in the panel, and the language of the texts we send you. Times in the panel are
                        Central Time, where the jobs are.
                    </CardDescription>
                </CardHeader>
                <CardContent className="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div className="space-y-3">
                        <div>
                            <Label htmlFor="first_name">First name</Label>
                            <Input
                                id="first_name"
                                value={data.first_name}
                                onChange={(e) => {
                                    setData('first_name', e.target.value);
                                }}
                            />
                        </div>
                        <div>
                            <Label htmlFor="last_name">Last name</Label>
                            <Input
                                id="last_name"
                                value={data.last_name}
                                onChange={(e) => {
                                    setData('last_name', e.target.value);
                                }}
                            />
                        </div>
                        <div>
                            <Label htmlFor="phone">Phone</Label>
                            <Input
                                id="phone"
                                type="tel"
                                value={data.phone}
                                onChange={(e) => {
                                    setData('phone', maskPhone(e.target.value, data.phone));
                                }}
                                placeholder="(555) 123-4567"
                            />
                        </div>
                    </div>
                    <LanguageField
                        value={data.language}
                        onChange={(language) => {
                            setData('language', language);
                        }}
                    />
                    <div className="flex justify-end border-t border-[hsl(var(--v2-border))] pt-4 md:col-span-2">
                        <Button type="submit" loading={processing}>
                            Save changes
                        </Button>
                    </div>
                </CardContent>
            </Card>
        </form>
    );
}

export default function ProfileEdit({ user }: Props): ReactElement {
    return (
        <>
            <Head title="Profile" />
            <Shell breadcrumbs={[{ label: 'Your profile' }]} eyebrow="Account" title="Your profile" contain="wide">
                <DetailsForm user={user} />
                <div className="mt-6">
                    <PasswordForm />
                </div>
            </Shell>
        </>
    );
}
