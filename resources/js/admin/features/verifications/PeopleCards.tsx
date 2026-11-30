import type { ReactElement } from 'react';
import { Card, CardHeader, CardTitle, CardContent } from '@/admin/ui/card';
import { formatPhone } from '@/admin/lib/formatters';
import type { Contractor } from './types';

type Company = NonNullable<Contractor['companies']>[number];

export function ContractorCard({ contractor, fullName }: { contractor: Contractor; fullName: string }): ReactElement {
    return (
        <Card>
            <CardHeader>
                <CardTitle>Contractor</CardTitle>
            </CardHeader>
            <CardContent className="space-y-2 text-sm">
                <div>
                    <strong>{fullName}</strong>
                </div>
                <div>{contractor.email}</div>
                {contractor.phone ? <div>{formatPhone(contractor.phone)}</div> : null}
            </CardContent>
        </Card>
    );
}

export function CompanyCard({ company }: { company: Company }): ReactElement {
    return (
        <Card>
            <CardHeader>
                <CardTitle>Company</CardTitle>
            </CardHeader>
            <CardContent className="space-y-1 text-sm">
                <div>
                    <strong>{company.name}</strong>
                </div>
                {company.primary_specialty ? (
                    <div className="text-xs text-[hsl(var(--v2-fg-muted))]">{company.primary_specialty}</div>
                ) : null}
                {company.service_area ? (
                    <div className="text-xs text-[hsl(var(--v2-fg-muted))]">Service area: {company.service_area}</div>
                ) : null}
                {company.hourly_rate ? (
                    <div className="text-xs text-[hsl(var(--v2-fg-muted))]">
                        Rate: {'$'}
                        {company.hourly_rate}/hr
                    </div>
                ) : null}
            </CardContent>
        </Card>
    );
}
