import { type FormEvent, type ReactElement } from 'react';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import type { User } from '@/types/user';
import { ContactFields, useContactForm } from '@/web/components/account/ContactFields';
import { useToastSave } from './useToastSave';

export function ProfileTab({ user, initialFocus }: { user: User; initialFocus: string }): ReactElement {
    const { form, setForm, firstNameRef, lastNameRef, phoneRef } = useContactForm(user, initialFocus);
    const { saving, save } = useToastSave(
        '/portal/account/update',
        'Profile saved',
        'We couldn’t save your changes. Try again.',
    );

    const submit = (e: FormEvent) => {
        e.preventDefault();
        void save(form);
    };

    return (
        <Card>
            <CardHeader>
                <CardTitle>Your details</CardTitle>
                <CardDescription>Used on appointments, invoices, and chat.</CardDescription>
            </CardHeader>
            <CardContent>
                <form onSubmit={submit} className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <ContactFields
                        form={form}
                        setForm={setForm}
                        firstNameRef={firstNameRef}
                        lastNameRef={lastNameRef}
                        phoneRef={phoneRef}
                    />
                    <div className="flex justify-end sm:col-span-2">
                        <Button type="submit" loading={saving}>
                            {saving ? 'Saving' : 'Save changes'}
                        </Button>
                    </div>
                </form>
            </CardContent>
        </Card>
    );
}
