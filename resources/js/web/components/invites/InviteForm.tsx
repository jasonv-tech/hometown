import type { ReactElement, RefObject } from 'react';
import { useCallback, useEffect, useRef, useState } from 'react';
import { toast } from 'sonner';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { copyLink, createInvite } from './requests';
import { EMPTY_INVITE_FORM, type InviteFormData } from './types';
import { FormPanel } from '@/web/components/shared/FormPanel';

/** Makes the link, copies it, and says who to send it to: the record's name when the email matched one. */
function useCreate(form: InviteFormData, onCreated: () => Promise<void>) {
    const [saving, setSaving] = useState(false);
    const create = async (): Promise<void> => {
        setSaving(true);
        try {
            const result = await createInvite(form);
            if (!result.ok) {
                toast.error(result.message);
                return;
            }
            const who = result.customerName || form.first_name.trim() || 'your customer';
            toast.success(
                (await copyLink(result.link))
                    ? `Link copied. Send it to ${who} by text or email.`
                    : `Link created. Copy it from the list and send it to ${who}.`,
            );
            await onCreated();
        } catch {
            toast.error('The link was not created. Check your internet connection and try again.');
        } finally {
            setSaving(false);
        }
    };
    return { saving, create };
}

interface FieldsProps {
    form: InviteFormData;
    updateField: <K extends keyof InviteFormData>(field: K, value: InviteFormData[K]) => void;
    nameRef: RefObject<HTMLInputElement>;
}

function Fields({ form, updateField, nameRef }: FieldsProps): ReactElement {
    return (
        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div className="space-y-1.5">
                <Label htmlFor="i-name">Customer name (optional)</Label>
                <Input
                    id="i-name"
                    placeholder="Jane Doe"
                    value={form.first_name}
                    onChange={(e) => {
                        updateField('first_name', e.target.value);
                    }}
                    ref={nameRef}
                />
            </div>
            <div className="space-y-1.5">
                <Label htmlFor="i-email">Email (optional)</Label>
                <Input
                    id="i-email"
                    type="email"
                    placeholder="jane@example.com"
                    value={form.email}
                    onChange={(e) => {
                        updateField('email', e.target.value);
                    }}
                    aria-describedby="i-email-hint"
                />
                <p id="i-email-hint" className="text-xs text-muted-foreground">
                    Filled in on their sign-up form.
                </p>
            </div>
            <div className="space-y-1.5 sm:col-span-2">
                <Label htmlFor="i-message">Personal message (optional)</Label>
                <Textarea
                    id="i-message"
                    rows={2}
                    placeholder="Hi Jane, I'd love to help you with your project…"
                    value={form.message}
                    onChange={(e) => {
                        updateField('message', e.target.value);
                    }}
                />
            </div>
        </div>
    );
}

export function InviteForm({
    onClose,
    onCreated,
}: {
    onClose: () => void;
    onCreated: () => Promise<void>;
}): ReactElement {
    const [form, setForm] = useState<InviteFormData>(EMPTY_INVITE_FORM);
    const nameRef = useRef<HTMLInputElement>(null);
    const updateField = useCallback(<K extends keyof InviteFormData>(field: K, value: InviteFormData[K]) => {
        setForm((prev) => ({ ...prev, [field]: value }));
    }, []);
    const { saving, create } = useCreate(form, onCreated);
    // The form opens on the first field.
    useEffect(() => {
        nameRef.current?.focus();
    }, []);

    return (
        <FormPanel
            title="Invite a customer"
            onClose={onClose}
            onSubmit={() => void create()}
            saving={saving}
            submitLabel="Create link"
            savingLabel="Creating…"
        >
            <Fields form={form} updateField={updateField} nameRef={nameRef} />
        </FormPanel>
    );
}
