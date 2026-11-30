import { type FormEvent, type ReactElement } from 'react';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import type { User } from '@/types/user';
import { ContactFields, useContactForm } from './ContactFields';
import { useSave } from './useSave';

function SavedNote({ savedAt }: { savedAt: number | null }): ReactElement {
    if (!savedAt) return <span />;
    return (
        <span className="text-xs text-muted-foreground">
            Saved · {new Date(savedAt).toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit' })}
        </span>
    );
}

export function ProfileForm({ user, initialFocus }: { user: User | null; initialFocus: string }): ReactElement {
    const { form, setForm, firstNameRef, lastNameRef, phoneRef } = useContactForm(user, initialFocus);
    const { saving, error, savedAt, save } = useSave(
        '/portal/account/update',
        'We couldn’t save your profile. Try again.',
    );

    const submit = (e: FormEvent) => {
        e.preventDefault();
        void save(form);
    };

    return (
        <Card>
            <CardHeader>
                <CardTitle className="text-base font-semibold">Personal details</CardTitle>
                <CardDescription>Customers see these on your invoices.</CardDescription>
            </CardHeader>
            <CardContent>
                <form onSubmit={submit} className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <ContactFields
                        form={form}
                        setForm={setForm}
                        firstNameRef={firstNameRef}
                        lastNameRef={lastNameRef}
                        phoneRef={phoneRef}
                        withIcons
                    />
                    {error && <p className="text-sm text-destructive sm:col-span-2">{error}</p>}
                    <div className="flex items-center justify-between sm:col-span-2">
                        <SavedNote savedAt={savedAt} />
                        <Button type="submit" loading={saving}>
                            Save changes
                        </Button>
                    </div>
                </form>
            </CardContent>
        </Card>
    );
}
