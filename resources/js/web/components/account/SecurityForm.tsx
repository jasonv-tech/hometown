import { useState, type FormEvent, type ReactElement } from 'react';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { TextField } from './TextField';
import { useSave } from './useSave';

const EMPTY = { current: '', next: '', confirm: '' };

export function SecurityForm(): ReactElement {
    const [pw, setPw] = useState(EMPTY);
    const { saving, error, savedAt, save } = useSave(
        '/portal/account/password',
        'We couldn’t update your password. Try again.',
    );
    const mismatch = pw.next !== pw.confirm;

    const change = async (e: FormEvent) => {
        e.preventDefault();
        if (mismatch) return;
        const ok = await save({ current_password: pw.current, password: pw.next, password_confirmation: pw.confirm });
        if (ok) setPw(EMPTY);
    };

    return (
        <Card>
            <CardHeader>
                <CardTitle className="text-base font-semibold">Change password</CardTitle>
                <CardDescription>Use a strong, unique password.</CardDescription>
            </CardHeader>
            <CardContent>
                <form onSubmit={(e) => void change(e)} className="max-w-md space-y-4">
                    <TextField
                        id="pw-current"
                        label="Current password"
                        type="password"
                        autoComplete="current-password"
                        value={pw.current}
                        onValue={(v) => {
                            setPw({ ...pw, current: v });
                        }}
                    />
                    <TextField
                        id="pw-next"
                        label="New password"
                        type="password"
                        autoComplete="new-password"
                        value={pw.next}
                        onValue={(v) => {
                            setPw({ ...pw, next: v });
                        }}
                    />
                    <div>
                        <TextField
                            id="pw-confirm"
                            label="Confirm password"
                            type="password"
                            autoComplete="new-password"
                            value={pw.confirm}
                            onValue={(v) => {
                                setPw({ ...pw, confirm: v });
                            }}
                        />
                        {pw.next && pw.confirm && mismatch && (
                            <p className="mt-1.5 text-xs text-destructive">Passwords do not match.</p>
                        )}
                    </div>
                    {error && <p className="text-sm text-destructive">{error}</p>}
                    {savedAt !== null && <p className="text-sm text-success-ink">Password updated.</p>}
                    <div className="flex justify-end">
                        <Button type="submit" loading={saving} disabled={!pw.current || !pw.next || mismatch}>
                            Update password
                        </Button>
                    </div>
                </form>
            </CardContent>
        </Card>
    );
}
