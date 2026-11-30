import type { ReactElement, ReactNode } from 'react';
import { Mail, Phone } from 'lucide-react';
import { Card, CardHeader, CardTitle, CardContent } from '@/admin/ui/card';
import { formatPhone } from '@/admin/lib/formatters';
import { cn } from '@/admin/lib/cn';

interface ContactCardProps {
    email: string;
    phone?: string | null;
    className?: string;
    /** Below the email and phone, for what the page adds. */
    children?: ReactNode;
}

/** A pro's email and phone, as the panel's record pages show them. */
export function ContactCard({ email, phone, className, children }: ContactCardProps): ReactElement {
    return (
        <Card className={cn(className)}>
            <CardHeader>
                <CardTitle>Contact</CardTitle>
            </CardHeader>
            <CardContent className="space-y-2 text-sm">
                <p className="flex items-center gap-2">
                    <Mail className="size-3.5 text-[hsl(var(--v2-fg-muted))]" /> {email}
                </p>
                <p className="flex items-center gap-2">
                    <Phone className="size-3.5 text-[hsl(var(--v2-fg-muted))]" />{' '}
                    {phone ? formatPhone(phone) : 'No phone on file'}
                </p>
                {children}
            </CardContent>
        </Card>
    );
}
