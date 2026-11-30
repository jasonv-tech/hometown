import type { ReactElement } from 'react';
import { Head, router } from '@inertiajs/react';
import { Clock } from 'lucide-react';
import { toast } from 'sonner';
import { Shell } from '@/admin/layouts/shell';
import { Card, CardHeader, CardTitle, CardContent, CardDescription } from '@/admin/ui/card';
import { formatDate } from '@/admin/lib/formatters';
import { EmptyState } from '@/admin/patterns/empty-state';
import { useConfirm } from '@/admin/patterns/confirm-dialog';
import { ContractorPicker } from '@/admin/patterns/contractor-picker';
import { AvailabilityForm } from '@/admin/features/availability/AvailabilityForm';
import type { AvailabilityRecord, Company } from '@/admin/features/availability/availability';
import { RecordCard } from '@/admin/features/availability/RecordCard';

interface Props {
    companies: Company[];
    selected_company_id: number | null;
    records: AvailabilityRecord[];
}

export default function ContractorAvailability({ companies, selected_company_id, records }: Props): ReactElement {
    const { confirm, ConfirmDialog } = useConfirm();

    const removeRecord = async (record: AvailabilityRecord) => {
        const ok = await confirm({
            title: record.date ? `Remove ${formatDate(record.date, 'EEEE, MMMM d')}?` : 'Remove their regular week?',
            description: 'Customers can book this contractor only in the hours that are left. This can’t be undone.',
            confirmLabel: 'Remove',
            variant: 'danger',
        });
        if (!ok) return;
        router.delete(`/dashboard/v2/availability/${String(record.id)}`, {
            preserveScroll: true,
            onSuccess: () => {
                toast.success('Removed');
            },
        });
    };

    return (
        <>
            {ConfirmDialog}
            <Head title="Contractor availability" />
            <Shell
                breadcrumbs={[{ label: 'Contractor availability' }]}
                title="Contractor availability"
                subtitle="The days and hours each contractor takes jobs."
                actions={
                    <ContractorPicker
                        companies={companies}
                        selected={selected_company_id}
                        path="/dashboard/v2/contractor-availability"
                    />
                }
            >
                {!selected_company_id ? (
                    <EmptyState
                        icon={Clock}
                        title="Pick a contractor"
                        description="Their work days, hours and days off show here."
                    />
                ) : (
                    <div className="grid grid-cols-1 items-start gap-4 lg:grid-cols-2">
                        <Card>
                            <CardHeader>
                                <CardTitle>Add availability</CardTitle>
                                <CardDescription>Their regular week, or one date that is different.</CardDescription>
                            </CardHeader>
                            <CardContent>
                                <AvailabilityForm key={selected_company_id} companyId={selected_company_id} />
                            </CardContent>
                        </Card>
                        <div className="space-y-3">
                            {records.length === 0 ? (
                                <EmptyState
                                    icon={Clock}
                                    title="No availability yet"
                                    description="Add their regular week with the form."
                                />
                            ) : (
                                records.map((r) => (
                                    <RecordCard key={r.id} record={r} onRemove={() => void removeRecord(r)} />
                                ))
                            )}
                        </div>
                    </div>
                )}
            </Shell>
        </>
    );
}
