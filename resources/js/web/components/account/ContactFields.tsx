import { useRef, useState, type ReactElement, type RefObject } from 'react';
import { Mail, Phone } from 'lucide-react';
import { formatPhone } from '@/lib/formatters';
import { useFocusFromLink } from '@/hooks/useFocusFromLink';
import { maskPhone } from '@/lib/phone';
import type { User } from '@/types/user';
import { TextField } from './TextField';

export interface ContactForm {
    first_name: string;
    last_name: string;
    email: string;
    phone: string;
}

interface ContactFormState {
    form: ContactForm;
    setForm: (form: ContactForm) => void;
    firstNameRef: RefObject<HTMLInputElement>;
    lastNameRef: RefObject<HTMLInputElement>;
    phoneRef: RefObject<HTMLInputElement>;
}

/** The account's name, email and phone as a form, with a link's ?focus= landing on the field it names. */
export function useContactForm(user: User | null, initialFocus: string): ContactFormState {
    const [form, setForm] = useState<ContactForm>(() => ({
        first_name: user?.first_name ?? '',
        last_name: user?.last_name ?? '',
        email: user?.email ?? '',
        phone: formatPhone(user?.phone),
    }));
    const firstNameRef = useRef<HTMLInputElement>(null);
    const lastNameRef = useRef<HTMLInputElement>(null);
    const phoneRef = useRef<HTMLInputElement>(null);
    const [refs] = useState(() => ({
        first_name: firstNameRef,
        last_name: lastNameRef,
        profile: firstNameRef,
        phone: phoneRef,
    }));
    useFocusFromLink(initialFocus, refs);

    return { form, setForm, firstNameRef, lastNameRef, phoneRef };
}

interface ContactFieldsProps {
    form: ContactForm;
    setForm: (form: ContactForm) => void;
    firstNameRef: RefObject<HTMLInputElement>;
    lastNameRef: RefObject<HTMLInputElement>;
    phoneRef: RefObject<HTMLInputElement>;
    /** The pro's form marks email and phone with their icons. */
    withIcons?: boolean;
}

export function ContactFields({
    form,
    setForm,
    firstNameRef,
    lastNameRef,
    phoneRef,
    withIcons = false,
}: ContactFieldsProps): ReactElement {
    return (
        <>
            <TextField
                id="first_name"
                label="First name"
                inputRef={firstNameRef}
                value={form.first_name}
                onValue={(v) => {
                    setForm({ ...form, first_name: v });
                }}
            />
            <TextField
                id="last_name"
                label="Last name"
                inputRef={lastNameRef}
                value={form.last_name}
                onValue={(v) => {
                    setForm({ ...form, last_name: v });
                }}
            />
            <TextField
                id="email"
                label="Email"
                {...(withIcons ? { icon: Mail } : {})}
                type="email"
                value={form.email}
                onValue={(v) => {
                    setForm({ ...form, email: v });
                }}
            />
            <TextField
                id="phone"
                label="Phone"
                {...(withIcons ? { icon: Phone } : {})}
                inputRef={phoneRef}
                type="tel"
                value={form.phone}
                onValue={(v) => {
                    setForm({ ...form, phone: maskPhone(v, form.phone) });
                }}
                placeholder="(555) 123-4567"
            />
        </>
    );
}
