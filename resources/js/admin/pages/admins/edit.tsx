import type { ReactElement } from 'react';
import { Head, router } from '@inertiajs/react';
import { toast } from 'sonner';
import { Trash2 } from 'lucide-react';
import { Shell } from '@/admin/layouts/shell';
import { Button } from '@/admin/ui/button';
import { AdminForm } from './form';
import { useConfirm } from '@/admin/patterns/confirm-dialog';

interface Props {
    admin: {
        id: number;
        first_name: string;
        last_name: string;
        email: string;
        phone: string | null;
        role: string;
        is_active: boolean;
    };
    roles: string[];
}

export default function AdminEdit({ admin, roles }: Props): ReactElement {
    const { confirm, ConfirmDialog } = useConfirm();

    const remove = async () => {
        const ok = await confirm({
            title: 'Remove admin',
            description: 'Are you sure you want to remove this admin?',
            confirmLabel: 'Remove',
            variant: 'danger',
        });
        if (!ok) return;
        router.delete(`/dashboard/v2/admins/${String(admin.id)}`, { onSuccess: () => toast.success('Removed') });
    };

    return (
        <>
            {ConfirmDialog}
            <Head title={`Edit ${admin.first_name}`} />
            <Shell
                breadcrumbs={[
                    { label: 'Admins', href: '/dashboard/v2/admins' },
                    { label: `${admin.first_name} ${admin.last_name}` },
                ]}
                title={`Edit ${admin.first_name} ${admin.last_name}`}
                contain="wide"
                actions={
                    <Button variant="destructive" size="sm" onClick={() => void remove()}>
                        <Trash2 className="size-3.5" /> Remove admin
                    </Button>
                }
            >
                <AdminForm
                    initial={{
                        first_name: admin.first_name,
                        last_name: admin.last_name,
                        email: admin.email,
                        phone: admin.phone ?? '',
                        role: admin.role,
                        password: '',
                        is_active: admin.is_active,
                    }}
                    roles={roles}
                    action={`/dashboard/v2/admins/${String(admin.id)}`}
                    method="put"
                    submitLabel="Save changes"
                />
            </Shell>
        </>
    );
}
