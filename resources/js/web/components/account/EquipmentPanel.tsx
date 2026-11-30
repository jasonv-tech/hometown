import { useState, type ReactElement } from 'react';
import { Plus } from 'lucide-react';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Button } from '@/components/ui/button';

import type { Equipment } from '@/web/components/account/types';
import { ListRow } from '@/web/components/account/ListRow';
import { delRequest } from '@/web/components/account/requests';
import { EquipmentDialog } from '@/web/components/account/EquipmentDialog';

export function EquipmentPanel({
    equipment,
    onChange,
}: {
    equipment: Equipment[];
    onChange: (e: Equipment[]) => void;
}): ReactElement {
    const [open, setOpen] = useState(false);
    const [editing, setEditing] = useState<Equipment | null>(null);

    const remove = async (id: number) => {
        try {
            const data = await delRequest<{ equipment?: Equipment[] }>(`/portal/account/equipment/${String(id)}`);
            if (data.equipment) onChange(data.equipment);
        } catch {
            // The row stays; removing it again tries again.
        }
    };

    const label = (e: Equipment) =>
        e.type === 'vehicle'
            ? [e.vehicle_year, e.vehicle_make, e.vehicle_model].filter(Boolean).join(' ') || 'Vehicle'
            : (e.tool_name ?? e.name ?? 'Tool');

    return (
        <Card>
            <CardHeader className="flex flex-row items-center justify-between space-y-0">
                <div>
                    <CardTitle className="text-base font-semibold">Equipment</CardTitle>
                    <CardDescription>Tools and vehicles you bring to jobs.</CardDescription>
                </div>
                <Button
                    size="sm"
                    onClick={() => {
                        setEditing(null);
                        setOpen(true);
                    }}
                >
                    <Plus className="h-4 w-4" />
                    Add equipment
                </Button>
            </CardHeader>
            <CardContent>
                {equipment.length === 0 ? (
                    <p className="text-sm text-muted-foreground">No equipment registered.</p>
                ) : (
                    <ul className="divide-y divide-border">
                        {equipment.map((e) => (
                            <ListRow
                                key={e.id}
                                title={label(e)}
                                detail={e.type === 'vehicle' ? (e.vehicle_type ?? 'Vehicle') : 'Tool'}
                                onEdit={() => {
                                    setEditing(e);
                                    setOpen(true);
                                }}
                                onRemove={() => void remove(e.id)}
                            />
                        ))}
                    </ul>
                )}
            </CardContent>

            <EquipmentDialog
                open={open}
                onOpenChange={setOpen}
                editing={editing}
                onSaved={(list) => {
                    onChange(list);
                    setOpen(false);
                }}
            />
        </Card>
    );
}
