import type { ReactElement, RefObject } from 'react';
import { useCallback, useEffect, useRef, useState } from 'react';
import { toast } from 'sonner';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { postForm } from '@/lib/json';
import { EMPTY_CUSTOMER_FORM, type CustomerFormData } from './customersData';
import { FormPanel } from '@/web/components/shared/FormPanel';

/** Adds the customer; null when it went in, else what to tell the pro. Throws when the server can't be reached. */
function addCustomer(form: CustomerFormData): Promise<string | null> {
    return postForm(
        '/portal/contractor/api/customers',
        {
            first_name: form.first_name,
            last_name: form.last_name || null,
            email: form.email || null,
            phone_e164: form.phone || null,
        },
        'We couldn’t save the customer. Try again.',
    );
}

interface FieldsProps {
    form: CustomerFormData;
    updateField: <K extends keyof CustomerFormData>(field: K, value: CustomerFormData[K]) => void;
    nameError: string | null;
    firstRef: RefObject<HTMLInputElement>;
}

function Fields({ form, updateField, nameError, firstRef }: FieldsProps): ReactElement {
    return (
        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div className="space-y-1.5">
                <Label htmlFor="c-first-name">First name</Label>
                <Input
                    id="c-first-name"
                    placeholder="John"
                    value={form.first_name}
                    onChange={(e) => {
                        updateField('first_name', e.target.value);
                    }}
                    aria-invalid={nameError ? true : undefined}
                    aria-describedby={nameError ? 'c-first-name-error' : undefined}
                    ref={firstRef}
                />
                {nameError ? (
                    <p id="c-first-name-error" role="alert" className="text-xs text-destructive">
                        {nameError}
                    </p>
                ) : null}
            </div>
            <div className="space-y-1.5">
                <Label htmlFor="c-last-name">Last name</Label>
                <Input
                    id="c-last-name"
                    placeholder="Smith"
                    value={form.last_name}
                    onChange={(e) => {
                        updateField('last_name', e.target.value);
                    }}
                />
            </div>
            <div className="space-y-1.5">
                <Label htmlFor="c-email">Email</Label>
                <Input
                    id="c-email"
                    type="email"
                    placeholder="john@example.com"
                    value={form.email}
                    onChange={(e) => {
                        updateField('email', e.target.value);
                    }}
                />
            </div>
            <div className="space-y-1.5">
                <Label htmlFor="c-phone">Phone</Label>
                <Input
                    id="c-phone"
                    type="tel"
                    placeholder="(555) 123-4567"
                    value={form.phone}
                    onChange={(e) => {
                        updateField('phone', e.target.value);
                    }}
                />
            </div>
        </div>
    );
}

/** A customer added by hand; the page reloads with them in the book. */
export function CustomerForm({ onClose }: { onClose: () => void }): ReactElement {
    const [form, setForm] = useState<CustomerFormData>(EMPTY_CUSTOMER_FORM);
    const [saving, setSaving] = useState(false);
    // Said under the field it is about, which takes the focus: a toast on a phone covered its label.
    const [nameError, setNameError] = useState<string | null>(null);
    const firstRef = useRef<HTMLInputElement>(null);
    useEffect(() => {
        firstRef.current?.focus();
    }, []);

    const updateField = useCallback(<K extends keyof CustomerFormData>(field: K, value: CustomerFormData[K]) => {
        setForm((prev) => ({ ...prev, [field]: value }));
        if (field === 'first_name') setNameError(null);
    }, []);

    const create = async (): Promise<void> => {
        if (!form.first_name.trim()) {
            setNameError('Add a first name.');
            firstRef.current?.focus();
            return;
        }
        setSaving(true);
        try {
            const failed = await addCustomer(form);
            if (failed) {
                toast.error(failed);
                return;
            }
            toast.success('Customer added');
            onClose();
            window.location.reload();
        } catch {
            toast.error('We couldn’t reach the server. Check your connection and try again.');
        } finally {
            setSaving(false);
        }
    };

    return (
        <FormPanel
            title="Add a new customer"
            onClose={onClose}
            onSubmit={() => void create()}
            saving={saving}
            submitLabel="Add customer"
            className="shadow-sm"
        >
            <Fields form={form} updateField={updateField} nameError={nameError} firstRef={firstRef} />
        </FormPanel>
    );
}
