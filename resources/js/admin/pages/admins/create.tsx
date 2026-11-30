import type { ReactElement } from 'react';
import { Head } from '@inertiajs/react';
import { Shell } from '@/admin/layouts/shell';
import { AdminForm } from './form';

interface Props {
    roles: string[];
}

export default function AdminCreate({ roles }: Props): ReactElement {
    return (
        <>
            <Head title="Add admin" />
            <Shell
                breadcrumbs={[{ label: 'Admins', href: '/dashboard/v2/admins' }, { label: 'New' }]}
                title="Add admin"
                contain="wide"
            >
                <AdminForm
                    initial={{
                        first_name: '',
                        last_name: '',
                        email: '',
                        phone: '',
                        role: 'admin',
                        password: '',
                        is_active: true,
                    }}
                    roles={roles}
                    action="/dashboard/v2/admins"
                    submitLabel="Add admin"
                />
            </Shell>
        </>
    );
}
