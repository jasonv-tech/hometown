import { type ReactElement } from 'react';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { AccountItemDialog } from '@/web/components/account/AccountItemDialog';
import type { Equipment } from '@/web/components/account/types';

interface EquipmentFormState {
    id: number | undefined;
    type: 'vehicle' | 'tool';
    name: string;
    vehicle_type: string;
    make: string;
    model: string;
    year: string;
}

function formFor(editing: Equipment | null): EquipmentFormState {
    if (!editing) return { id: undefined, type: 'tool', name: '', vehicle_type: '', make: '', model: '', year: '' };
    return {
        id: editing.id,
        type: editing.type,
        name: editing.tool_name ?? editing.name ?? '',
        vehicle_type: editing.vehicle_type ?? '',
        make: editing.vehicle_make ?? '',
        model: editing.vehicle_model ?? '',
        year: editing.vehicle_year ?? '',
    };
}

type SetForm = (form: EquipmentFormState) => void;

function Field({
    id,
    label,
    children,
    wide = false,
}: {
    id: string;
    label: string;
    children: ReactElement;
    wide?: boolean;
}): ReactElement {
    return (
        <div className={wide ? 'space-y-1.5 sm:col-span-2' : 'space-y-1.5'}>
            <Label htmlFor={id}>{label}</Label>
            {children}
        </div>
    );
}

function VehicleFields({ form, setForm }: { form: EquipmentFormState; setForm: SetForm }): ReactElement {
    const text = (key: 'vehicle_type' | 'make' | 'model' | 'year', id: string, extra: Record<string, unknown> = {}) => (
        <Input
            id={id}
            {...extra}
            value={form[key]}
            onChange={(e) => {
                setForm({ ...form, [key]: e.target.value });
            }}
        />
    );
    return (
        <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <Field id="eq-vtype" label="Vehicle type" wide>
                {text('vehicle_type', 'eq-vtype', { placeholder: 'Truck, van…' })}
            </Field>
            <Field id="eq-make" label="Make">
                {text('make', 'eq-make')}
            </Field>
            <Field id="eq-model" label="Model">
                {text('model', 'eq-model')}
            </Field>
            <Field id="eq-year" label="Year">
                {text('year', 'eq-year', { maxLength: 4 })}
            </Field>
        </div>
    );
}

function KindAndName({ form, setForm }: { form: EquipmentFormState; setForm: SetForm }): ReactElement {
    return (
        <>
            <Field id="eq-type" label="Type">
                <Select
                    value={form.type}
                    onValueChange={(v) => {
                        setForm({ ...form, type: v as 'vehicle' | 'tool' });
                    }}
                >
                    <SelectTrigger id="eq-type">
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="tool">Tool</SelectItem>
                        <SelectItem value="vehicle">Vehicle</SelectItem>
                    </SelectContent>
                </Select>
            </Field>
            {form.type === 'tool' ? (
                <Field id="eq-name" label="Tool name">
                    <Input
                        id="eq-name"
                        required
                        value={form.name}
                        onChange={(e) => {
                            setForm({ ...form, name: e.target.value });
                        }}
                        placeholder="e.g. Chainsaw"
                    />
                </Field>
            ) : (
                <VehicleFields form={form} setForm={setForm} />
            )}
        </>
    );
}

export function EquipmentDialog({
    open,
    onOpenChange,
    editing,
    onSaved,
}: {
    open: boolean;
    onOpenChange: (o: boolean) => void;
    editing: Equipment | null;
    onSaved: (items: Equipment[]) => void;
}): ReactElement {
    return (
        <AccountItemDialog
            open={open}
            onOpenChange={onOpenChange}
            title={editing ? 'Edit equipment' : 'Add equipment'}
            description="A vehicle or tool you use on the job."
            editing={editing}
            startFrom={formFor}
            url="/portal/account/equipment"
            listKey="equipment"
            failMessage="We couldn’t save the equipment. Try again."
            onSaved={onSaved}
            fields={(form, setForm) => <KindAndName form={form} setForm={setForm} />}
        />
    );
}
