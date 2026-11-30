import type { ReactElement } from 'react';
import * as React from 'react';
import { useForm } from '@inertiajs/react';
import { toast } from 'sonner';
import { Card, CardHeader, CardTitle, CardContent } from '@/admin/ui/card';
import { Label } from '@/admin/ui/label';
import { Button } from '@/admin/ui/button';
import { Select } from '@/admin/ui/select';
import { Checkbox } from '@/admin/ui/checkbox';
import { TextField } from '@/admin/patterns/text-field';

export interface AdminFormValues {
    first_name: string;
    last_name: string;
    email: string;
    phone: string;
    role: string;
    password: string;
    is_active: boolean;
}

interface Props {
    initial: AdminFormValues;
    roles: string[];
    action: string;
    method?: 'post' | 'put' | 'patch';
    submitLabel: string;
}

const roleName = (role: string): string => role.replace(/_/g, ' ').replace(/^./, (c) => c.toUpperCase());

export function AdminForm({ initial, roles, action, method = 'post', submitLabel }: Props): ReactElement {
    const { data, setData, errors, processing, post, put, patch } = useForm<AdminFormValues>(initial);
    const creating = method === 'post';

    const submit = (e: React.FormEvent): void => {
        e.preventDefault();
        const send = { post, put, patch }[method];
        send(action, {
            preserveScroll: true,
            onSuccess: () => toast.success('Saved'),
            onError: () => toast.error('Check the form'),
        });
    };
    const field = (key: 'first_name' | 'last_name' | 'email' | 'phone' | 'password') => ({
        id: key,
        value: data[key],
        error: errors[key],
        onChange: (value: string) => {
            setData(key, value);
        },
    });

    return (
        <form onSubmit={submit} className="grid grid-cols-1 gap-4 md:grid-cols-2">
            <Card className="md:col-span-2">
                <CardHeader>
                    <CardTitle>Admin details</CardTitle>
                </CardHeader>
                <CardContent className="grid grid-cols-1 gap-3 md:grid-cols-2">
                    <TextField label="First name" {...field('first_name')} />
                    <TextField label="Last name" {...field('last_name')} />
                    <TextField label="Email" type="email" {...field('email')} />
                    <TextField label="Phone" {...field('phone')} />
                    <div>
                        <Label htmlFor="role">Role</Label>
                        <Select
                            id="role"
                            value={data.role}
                            onChange={(e) => {
                                setData('role', e.target.value);
                            }}
                            className="w-full"
                        >
                            {roles.map((r) => (
                                <option key={r} value={r}>
                                    {roleName(r)}
                                </option>
                            ))}
                        </Select>
                    </div>
                    <TextField
                        label={creating ? 'Password' : 'New password (leave empty to keep the current one)'}
                        type="password"
                        hint={
                            creating
                                ? 'We don’t email it. Share it with them yourself; they can change it in their profile.'
                                : undefined
                        }
                        {...field('password')}
                    />
                    <div className="flex items-center gap-2">
                        <Checkbox
                            id="is_active"
                            checked={data.is_active}
                            onChange={(e) => {
                                setData('is_active', e.target.checked);
                            }}
                        />
                        <Label htmlFor="is_active" className="cursor-pointer text-sm font-normal">
                            Account active
                        </Label>
                    </div>
                </CardContent>
            </Card>
            <div className="flex justify-end border-t border-[hsl(var(--v2-border))] pt-4 md:col-span-2">
                <Button type="submit" loading={processing}>
                    {submitLabel}
                </Button>
            </div>
        </form>
    );
}
