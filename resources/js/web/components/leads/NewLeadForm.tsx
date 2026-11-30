import { useState, type ReactElement } from 'react';
import { motion } from 'framer-motion';
import { toast } from 'sonner';
import { postForm } from '@/lib/json';
import { fadeIn } from '@/lib/motion';
import { TextField } from '@/web/components/account/TextField';
import { FormPanel } from '@/web/components/shared/FormPanel';

interface LeadFields {
    first_name: string;
    last_name: string;
    email: string;
    phone: string;
    service_type: string;
    description: string;
}

const EMPTY: LeadFields = { first_name: '', last_name: '', email: '', phone: '', service_type: '', description: '' };

const FIELDS: { key: keyof LeadFields; id: string; label: string; placeholder: string; type?: string }[] = [
    { key: 'first_name', id: 'l-first-name', label: 'First name', placeholder: 'Jane' },
    { key: 'last_name', id: 'l-last-name', label: 'Last name', placeholder: 'Doe' },
    { key: 'email', id: 'l-email', label: 'Email', placeholder: 'jane@example.com', type: 'email' },
    { key: 'phone', id: 'l-phone', label: 'Phone', placeholder: '(555) 123-4567', type: 'tel' },
    {
        key: 'service_type',
        id: 'l-service',
        label: 'Service interested in',
        placeholder: 'Landscaping, painting, HVAC…',
    },
    { key: 'description', id: 'l-description', label: 'Notes', placeholder: 'Any additional details…' },
];

/** Adds the lead; true when the server took it, and the reason shown when it did not. */
async function createLead(f: LeadFields): Promise<boolean> {
    try {
        const failed = await postForm(
            '/portal/contractor/api/leads',
            {
                first_name: f.first_name,
                last_name: f.last_name || null,
                email: f.email || null,
                phone_e164: f.phone || null,
                service_type: f.service_type || null,
                description: f.description || null,
            },
            'We couldn’t save the lead. Try again.',
        );
        if (failed === null) return true;
        toast.error(failed);
    } catch {
        toast.error('We couldn’t reach the server. Check your connection and try again.');
    }
    return false;
}

/** A lead the pro adds by hand; Escape closes it. The page reloads with the lead on the board. */
export function NewLeadForm({ onClose }: { onClose: () => void }): ReactElement {
    const [form, setForm] = useState(EMPTY);
    const [saving, setSaving] = useState(false);

    const save = async (): Promise<void> => {
        if (!form.first_name.trim()) {
            toast.error('First name is required');
            return;
        }
        setSaving(true);
        const ok = await createLead(form);
        setSaving(false);
        if (!ok) return;
        toast.success('Lead added to your pipeline');
        onClose();
        window.location.reload();
    };

    return (
        <motion.div variants={fadeIn} initial="hidden" animate="visible">
            <FormPanel
                title="Add a new lead"
                onClose={onClose}
                onSubmit={() => void save()}
                saving={saving}
                submitLabel="Add lead"
                className="mb-6 shadow-sm"
            >
                <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    {FIELDS.map((f) => (
                        <TextField
                            key={f.key}
                            id={f.id}
                            label={f.label}
                            placeholder={f.placeholder}
                            {...(f.type ? { type: f.type } : {})}
                            value={form[f.key]}
                            onValue={(v) => {
                                setForm({ ...form, [f.key]: v });
                            }}
                        />
                    ))}
                </div>
            </FormPanel>
        </motion.div>
    );
}
