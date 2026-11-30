import type { ReactElement } from 'react';
import { Head, Link, router } from '@inertiajs/react';
import { Pencil, Plus } from 'lucide-react';
import { Shell } from '@/admin/layouts/shell';
import { DataTable, type Column } from '@/admin/patterns/data-table';
import { Badge } from '@/admin/ui/badge';
import { Button } from '@/admin/ui/button';

interface Admin {
    id: number;
    first_name: string;
    last_name: string;
    email: string;
    role: string;
    is_active: boolean;
}

interface Props {
    admins: { data: Admin[]; meta: { current_page: number; last_page: number; per_page: number; total: number } };
    filters: { q?: string };
}

// The most access reads strongest; no role is a warning or an error.
const roleTone: Record<string, 'primary' | 'info' | 'neutral'> = {
    super_admin: 'primary',
    admin: 'info',
};

/** "super_admin" as "Super admin". */
function roleLabel(role: string): string {
    const words = role.replace(/_/g, ' ');
    return words.charAt(0).toUpperCase() + words.slice(1);
}

export default function AdminsIndex({ admins }: Props): ReactElement {
    const columns: Column<Admin>[] = [
        {
            key: 'name',
            header: 'Name',
            render: (a) => (
                <Link
                    href={`/dashboard/v2/admins/${String(a.id)}/edit`}
                    className="font-medium text-[hsl(var(--v2-fg))] hover:underline"
                >
                    {a.first_name} {a.last_name}
                </Link>
            ),
        },
        { key: 'email', header: 'Email', render: (a) => a.email },
        {
            key: 'role',
            header: 'Role',
            render: (a) => <Badge tone={roleTone[a.role] ?? 'neutral'}>{roleLabel(a.role)}</Badge>,
        },
        {
            key: 'status',
            header: 'Status',
            render: (a) => (
                <Badge tone={a.is_active ? 'success' : 'destructive'}>{a.is_active ? 'Active' : 'Suspended'}</Badge>
            ),
        },
        {
            key: 'actions',
            header: '',
            align: 'right',
            render: (a) => (
                <Button size="sm" variant="ghost" asChild>
                    <Link href={`/dashboard/v2/admins/${String(a.id)}/edit`}>
                        <Pencil className="size-3.5" />
                        {/* On a phone the button has the card's width: an icon alone there read as nothing. */}
                        <span className="sr-only max-sm:not-sr-only">
                            Edit<span className="sr-only"> {a.first_name}</span>
                        </span>
                    </Link>
                </Button>
            ),
        },
    ];

    return (
        <>
            <Head title="Admins" />
            <Shell
                breadcrumbs={[{ label: 'Admins' }]}
                title="Admins"
                actions={
                    <Button asChild>
                        <Link href="/dashboard/v2/admins/create">
                            <Plus className="size-4" /> Add admin
                        </Link>
                    </Button>
                }
            >
                <DataTable
                    columns={columns}
                    rows={admins.data}
                    meta={admins.meta}
                    rowKey={(a) => a.id}
                    basePath="/dashboard/v2/admins"
                    onSearch={(q) => {
                        router.get(
                            '/dashboard/v2/admins',
                            { q },
                            { preserveState: true, preserveScroll: true, replace: true },
                        );
                    }}
                    emptyTitle="No admins"
                />
            </Shell>
        </>
    );
}
