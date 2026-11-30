import type { FormEvent, ReactElement } from 'react';
import { useState } from 'react';
import { Card, CardContent } from '@/components/ui/card';
import { Button } from '@/components/ui/button';
import { Textarea } from '@/components/ui/textarea';
import EmptyState from '@/components/ui/EmptyState';
import { IconPencil } from '@/components/icons';
import { csrfToken } from '@/lib/csrf';
import { formatRelativeTime } from '@/lib/formatters';
import { readJson } from '@/lib/json';
import type { Note } from './types';

function NoteList({ notes }: { notes: Note[] }): ReactElement {
    if (notes.length === 0) {
        return (
            <EmptyState
                icon={<IconPencil size={24} />}
                title="No notes yet"
                description="Notes you save about this customer stay here."
            />
        );
    }
    return (
        <Card className="overflow-hidden p-0 shadow-sm">
            <ul className="divide-y divide-border">
                {notes.map((note) => (
                    <li key={note.id} className="px-4 py-3 sm:px-5">
                        <p className="text-sm whitespace-pre-line text-foreground">{note.body}</p>
                        <p className="mt-1 text-xs text-muted-foreground">
                            {[note.author, note.created_at ? formatRelativeTime(note.created_at) : null]
                                .filter(Boolean)
                                .join(' · ')}
                            {note.pinned ? ' · Pinned' : null}
                        </p>
                    </li>
                ))}
            </ul>
        </Card>
    );
}

export function NotesTab({
    customerId,
    notes,
    onAdded,
}: {
    customerId: number;
    notes: Note[];
    onAdded: (note: Note) => void;
}): ReactElement {
    const [body, setBody] = useState('');
    const [saving, setSaving] = useState(false);
    const [error, setError] = useState<string | null>(null);

    const save = async (event: FormEvent): Promise<void> => {
        event.preventDefault();
        if (!body.trim()) return;
        setSaving(true);
        setError(null);
        try {
            const response = await fetch(`/portal/contractor/customers/${String(customerId)}/notes`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken(),
                },
                credentials: 'same-origin',
                body: JSON.stringify({ body: body.trim() }),
            });
            if (!response.ok) throw new Error(String(response.status));
            const data = await readJson<{ note: Note }>(response);
            onAdded(data.note);
            setBody('');
        } catch {
            setError("We couldn't save that note. Try again.");
        } finally {
            setSaving(false);
        }
    };

    return (
        <div className="space-y-4">
            <Card className="shadow-sm">
                <CardContent className="pt-6">
                    <form onSubmit={(a) => void save(a)} className="space-y-3">
                        <label htmlFor="customer-note" className="text-sm font-medium text-foreground">
                            Add a note
                        </label>
                        <Textarea
                            id="customer-note"
                            value={body}
                            onChange={(e) => {
                                setBody(e.target.value);
                            }}
                            rows={3}
                            maxLength={5000}
                            placeholder="Gate code, pets, how they like to be reached…"
                        />
                        <div className="flex items-center justify-between gap-3">
                            <p className="text-xs text-muted-foreground">Only you and your team see notes.</p>
                            <Button type="submit" disabled={saving || !body.trim()}>
                                {saving ? 'Saving…' : 'Save note'}
                            </Button>
                        </div>
                        {error ? (
                            <p role="alert" className="text-sm text-destructive">
                                {error}
                            </p>
                        ) : null}
                    </form>
                </CardContent>
            </Card>

            <NoteList notes={notes} />
        </div>
    );
}
