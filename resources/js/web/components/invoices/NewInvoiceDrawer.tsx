import { useState, type FormEvent, type ReactElement } from 'react';
import { FileText } from 'lucide-react';
import { toast } from 'sonner';
import { Button } from '@/components/ui/button';
import { Drawer } from '@/components/ui/Drawer';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { CustomerPicker } from './CustomerPicker';
import type { ClientLite } from './invoiceTypes';
import { LineItems } from './LineItems';
import { createInvoice, type NewInvoice } from './useNewInvoice';

export function NewInvoiceDrawer({ form, clients }: { form: NewInvoice; clients: ClientLite[] }): ReactElement {
    const [saving, setSaving] = useState(false);
    const submit = async (e: FormEvent) => {
        e.preventDefault();
        if (!form.canSubmit) return;
        setSaving(true);
        const result = await createInvoice(form);
        setSaving(false);
        if (!result.ok) {
            toast.error(result.message);
            return;
        }
        form.setOpen(false);
        window.location.href = result.href;
    };

    return (
        <Drawer
            open={form.open}
            onOpenChange={form.setOpen}
            title="New invoice"
            description="Choose the customer, add line items and issue it."
            width="max-w-2xl"
        >
            <form onSubmit={(e) => void submit(e)} className="space-y-5 p-6">
                <CustomerPicker clients={clients} form={form} />
                <div className="space-y-1.5">
                    <Label htmlFor="due_at">Due date</Label>
                    <Input
                        id="due_at"
                        type="date"
                        value={form.dueAt}
                        onChange={(e) => {
                            form.setDueAt(e.target.value);
                        }}
                    />
                </div>
                <LineItems items={form.items} setItems={form.setItems} />
                <div className="space-y-1.5">
                    <Label htmlFor="notes">Notes (optional)</Label>
                    <Textarea
                        id="notes"
                        rows={3}
                        value={form.notes}
                        onChange={(e) => {
                            form.setNotes(e.target.value);
                        }}
                        placeholder="Payment terms, thank-you note…"
                    />
                </div>
                <div className="flex justify-end gap-2">
                    <Button
                        type="button"
                        variant="outline"
                        onClick={() => {
                            form.setOpen(false);
                        }}
                    >
                        Cancel
                    </Button>
                    <Button type="submit" loading={saving} disabled={!form.canSubmit}>
                        <FileText className="h-4 w-4" />
                        Issue invoice
                    </Button>
                </div>
            </form>
        </Drawer>
    );
}
