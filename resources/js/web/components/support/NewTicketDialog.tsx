import { useState, type FormEvent, type ReactElement } from 'react';
import axios from 'axios';
import { AlertCircle } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';

/** The server's own words for the daily limit, or ours for anything else. */
function createErrorOf(error: unknown): string {
    if (axios.isAxiosError<{ message?: string }>(error) && error.response?.status === 429) {
        return error.response.data.message ?? 'You can only create up to 3 support tickets per day.';
    }
    return 'We couldn’t open the ticket. Try again.';
}

function TicketFields({
    subject,
    setSubject,
    message,
    setMessage,
}: {
    subject: string;
    setSubject: (value: string) => void;
    message: string;
    setMessage: (value: string) => void;
}): ReactElement {
    return (
        <>
            <div className="space-y-2">
                <Label htmlFor="ticket-subject">Subject</Label>
                <Input
                    id="ticket-subject"
                    value={subject}
                    onChange={(e) => {
                        setSubject(e.target.value);
                    }}
                    placeholder="What do you need help with?"
                    className="h-10"
                    required
                />
            </div>
            <div className="space-y-2">
                <Label htmlFor="ticket-message">Message</Label>
                <Textarea
                    id="ticket-message"
                    value={message}
                    onChange={(e) => {
                        setMessage(e.target.value);
                    }}
                    placeholder="Describe your issue in detail…"
                    rows={5}
                    className="resize-none"
                    required
                />
            </div>
        </>
    );
}

export default function NewTicketDialog({
    open,
    setOpen,
    onCreated,
}: {
    open: boolean;
    setOpen: (open: boolean) => void;
    onCreated: (ticketId: number) => void;
}): ReactElement {
    const [subject, setSubject] = useState('');
    const [message, setMessage] = useState('');
    const [creating, setCreating] = useState(false);
    const [createError, setCreateError] = useState('');
    const close = (): void => {
        setOpen(false);
        setCreateError('');
    };

    const create = async (e: FormEvent) => {
        e.preventDefault();
        if (!subject.trim() || !message.trim()) return;
        setCreating(true);
        setCreateError('');
        try {
            const response = await axios.post<{ success: boolean; ticket: { id: number } }>('/portal/api/support', {
                subject: subject.trim(),
                message: message.trim(),
            });
            if (response.data.success) {
                setSubject('');
                setMessage('');
                setOpen(false);
                onCreated(response.data.ticket.id);
            }
        } catch (error) {
            setCreateError(createErrorOf(error));
        } finally {
            setCreating(false);
        }
    };

    return (
        <Dialog
            open={open}
            onOpenChange={(isOpen) => {
                if (isOpen) setOpen(true);
                else close();
            }}
        >
            <DialogContent className="sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle>New ticket</DialogTitle>
                </DialogHeader>
                <form onSubmit={(e) => void create(e)} className="space-y-4">
                    <TicketFields subject={subject} setSubject={setSubject} message={message} setMessage={setMessage} />
                    {createError && (
                        <div
                            className="flex items-center gap-2 rounded-lg border border-destructive/20 bg-destructive/10 p-3 text-sm text-destructive"
                            role="alert"
                        >
                            <AlertCircle className="h-4 w-4 flex-shrink-0" />
                            {createError}
                        </div>
                    )}
                    <DialogFooter>
                        <Button type="button" variant="outline" onClick={close}>
                            Cancel
                        </Button>
                        <Button type="submit" loading={creating}>
                            {creating ? 'Sending…' : 'Send ticket'}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
