import { useState, type FormEvent, type ReactElement } from 'react';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { TextField } from '@/web/components/account/TextField';
import { useToastSave } from './useToastSave';

const EMPTY = { current_password: '', password: '', password_confirmation: '' };

export function SecurityTab(): ReactElement {
    const [form, setForm] = useState(EMPTY);
    const { saving, save } = useToastSave(
        '/portal/account/password',
        'Password updated',
        'We couldn’t change your password. Try again.',
    );

    const submit = async (e: FormEvent) => {
        e.preventDefault();
        if (await save(form)) setForm(EMPTY);
    };

    return (
        <Card>
            <CardHeader>
                <CardTitle>Password</CardTitle>
                <CardDescription>Use a strong password. We sign you out of other devices on change.</CardDescription>
            </CardHeader>
            <CardContent>
                <form onSubmit={(e) => void submit(e)} className="grid grid-cols-1 gap-4 sm:max-w-md">
                    <TextField
                        id="current_password"
                        label="Current password"
                        type="password"
                        value={form.current_password}
                        onValue={(v) => {
                            setForm({ ...form, current_password: v });
                        }}
                    />
                    <TextField
                        id="password"
                        label="New password"
                        type="password"
                        value={form.password}
                        onValue={(v) => {
                            setForm({ ...form, password: v });
                        }}
                    />
                    <TextField
                        id="password_confirmation"
                        label="Confirm new password"
                        type="password"
                        value={form.password_confirmation}
                        onValue={(v) => {
                            setForm({ ...form, password_confirmation: v });
                        }}
                    />
                    <div className="flex justify-end">
                        <Button type="submit" loading={saving}>
                            {saving ? 'Saving' : 'Update password'}
                        </Button>
                    </div>
                </form>
            </CardContent>
        </Card>
    );
}
