import type { ReactElement } from 'react';
import { Head } from '@inertiajs/react';
import { KeyRound, Users } from 'lucide-react';
import { Shell } from '@/admin/layouts/shell';
import { Card, CardHeader, CardTitle, CardContent, CardDescription } from '@/admin/ui/card';
import { EmptyState } from '@/admin/patterns/empty-state';

interface Role {
    slug: string;
    name: string;
    description: string | null;
    people: number;
    everything: boolean;
    areas: { area: string; permissions: string[] }[];
}

interface Props {
    roles: Role[];
}

export default function RolesIndex({ roles }: Props): ReactElement {
    return (
        <>
            <Head title="Roles" />
            <Shell
                breadcrumbs={[{ label: 'Roles' }]}
                title="Roles & permissions"
                subtitle="Who can do what in this panel. A person gets a role on the Admins page."
            >
                {roles.length === 0 ? (
                    <EmptyState
                        icon={KeyRound}
                        title="No roles yet"
                        description="Roles come with the platform’s setup. Each person’s access is chosen on the Admins page."
                    />
                ) : (
                    <div className="grid grid-cols-1 gap-4 lg:grid-cols-2">
                        {roles.map((role) => (
                            <Card key={role.slug}>
                                <CardHeader>
                                    <div className="flex items-start justify-between gap-3">
                                        <CardTitle>{role.name}</CardTitle>
                                        <span className="inline-flex shrink-0 items-center gap-1 text-xs text-[hsl(var(--v2-fg-muted))]">
                                            <Users className="size-3.5" />
                                            {role.people === 1 ? '1 person' : `${String(role.people)} people`}
                                        </span>
                                    </div>
                                    {role.description ? <CardDescription>{role.description}</CardDescription> : null}
                                </CardHeader>
                                <CardContent>
                                    {role.everything ? (
                                        <p className="text-sm text-[hsl(var(--v2-fg))]">Everything in the panel.</p>
                                    ) : role.areas.length === 0 ? (
                                        <p className="text-sm text-[hsl(var(--v2-fg-muted))]">
                                            No permissions in the panel.
                                        </p>
                                    ) : (
                                        <dl className="space-y-3">
                                            {role.areas.map((area) => (
                                                <div key={area.area}>
                                                    <dt className="text-[11px] font-semibold tracking-wider text-[hsl(var(--v2-fg-muted))] uppercase">
                                                        {area.area}
                                                    </dt>
                                                    <dd className="mt-1 text-sm text-[hsl(var(--v2-fg))]">
                                                        {area.permissions.join(', ')}
                                                    </dd>
                                                </div>
                                            ))}
                                        </dl>
                                    )}
                                </CardContent>
                            </Card>
                        ))}
                    </div>
                )}
            </Shell>
        </>
    );
}
