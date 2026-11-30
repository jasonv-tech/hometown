import { useState, type ReactElement } from 'react';
import { Star, CheckCircle2, Loader2 } from 'lucide-react';
import { toast } from 'sonner';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Textarea } from '@/components/ui/textarea';
import { CompanyBadge } from '@/components/shared/CompanyBadge';
import { api } from '@/lib/api';
import { formatDate } from '@/lib/formatters';
import { cn } from '@/lib/utils';
import { STARS } from '@/web/components/client-appointment/types';
import type { MyReview, Pending } from './types';

function StarsDisplay({ stars }: { stars: number }): ReactElement {
    return (
        <div className="flex gap-0.5" aria-label={`${String(stars)} stars`}>
            {STARS.map((n) => (
                <Star
                    key={n}
                    className={cn('h-4 w-4', n <= stars ? 'fill-primary text-primary' : 'text-muted-foreground/50')}
                />
            ))}
        </div>
    );
}

function StarPicker({ stars, onPick }: { stars: number; onPick: (stars: number) => void }): ReactElement {
    return (
        <div className="flex gap-1 py-1">
            {STARS.map((n) => (
                <button
                    key={n}
                    type="button"
                    onClick={() => {
                        onPick(n);
                    }}
                    aria-label={`${String(n)} stars`}
                    className="transition-transform"
                >
                    <Star
                        className={cn('h-7 w-7', n <= stars ? 'fill-primary text-primary' : 'text-muted-foreground/50')}
                    />
                </button>
            ))}
        </div>
    );
}

function ReviewForm({
    appointmentId,
    goesPublic,
    onDone,
}: {
    appointmentId: number;
    goesPublic: boolean;
    onDone: () => void;
}): ReactElement {
    const [stars, setStars] = useState(5);
    const [comment, setComment] = useState('');
    const [submitting, setSubmitting] = useState(false);

    const submit = async (): Promise<void> => {
        setSubmitting(true);
        const res = await api.post('/portal/client/reviews', {
            appointment_id: appointmentId,
            stars,
            comment: comment.trim() || undefined,
        });
        setSubmitting(false);
        if (res.success) {
            toast.success(
                goesPublic
                    ? 'Thanks. Your review is on the pro’s public page.'
                    : 'Saved with this appointment. Your earlier review is the one others see.',
            );
            // A beat to read the toast before the page shows the review in its place.
            window.setTimeout(() => {
                window.location.reload();
            }, 400);
        } else {
            toast.error(res.message ?? 'We couldn’t save your review. Try again.');
        }
    };

    return (
        <CardHeader className="border-t border-border pt-4">
            <CardTitle className="text-sm">Your review</CardTitle>
            <p className="text-xs text-muted-foreground">
                {goesPublic
                    ? 'Your rating shows on the pro’s public page.'
                    : 'You reviewed this pro before, and that review stays the one others see. This rating stays with this appointment.'}
            </p>
            <StarPicker stars={stars} onPick={setStars} />
            <Textarea
                placeholder={
                    goesPublic ? 'What should other customers know about this job?' : 'Anything to add about this job?'
                }
                value={comment}
                maxLength={2000}
                onChange={(e) => {
                    setComment(e.target.value);
                }}
            />
            <div className="flex justify-end gap-2 pt-2">
                <Button type="button" variant="outline" size="sm" onClick={onDone}>
                    Cancel
                </Button>
                <Button type="button" size="sm" onClick={() => void submit()} disabled={submitting}>
                    {submitting ? (
                        <Loader2 className="mr-1 h-3.5 w-3.5 animate-spin" />
                    ) : (
                        <CheckCircle2 className="mr-1 h-3.5 w-3.5" />
                    )}
                    Submit
                </Button>
            </div>
        </CardHeader>
    );
}

export function PendingCard({
    p,
    open,
    onOpen,
    onClose,
}: {
    p: Pending;
    open: boolean;
    onOpen: () => void;
    onClose: () => void;
}): ReactElement {
    return (
        <Card className="shadow-sm transition-shadow hover:shadow-md">
            <CardContent className="flex flex-col gap-3 py-4 md:flex-row md:items-center md:justify-between">
                <div className="flex items-center gap-3">
                    <CompanyBadge name={p.company?.name ?? 'Your pro'} logoUrl={p.company?.logo_url} size="md" />
                    <div>
                        <p className="text-sm font-medium text-foreground">{p.company?.name ?? 'Your pro'}</p>
                        <p className="text-xs text-muted-foreground">
                            {p.service_title ?? 'Your job'} · completed{' '}
                            <span className="whitespace-nowrap">{formatDate(p.completed_at)}</span>
                        </p>
                    </div>
                </div>
                <Button size="sm" onClick={onOpen}>
                    Leave a review
                </Button>
            </CardContent>
            {open ? <ReviewForm appointmentId={p.appointment_id} goesPublic={p.goes_public} onDone={onClose} /> : null}
        </Card>
    );
}

/** The stars and the words under the pro they are about, not across the card from them. */
export function ReviewCard({ r }: { r: MyReview }): ReactElement {
    return (
        <Card className="shadow-sm transition-shadow hover:shadow-md">
            {/* The stars and the words under the pro they are about, not across the card from them. */}
            <CardContent className="flex items-start gap-3 py-4">
                <CompanyBadge name={r.company?.name ?? 'Your pro'} logoUrl={r.company?.logo_url} size="md" />
                <div className="min-w-0 flex-1">
                    <div className="flex flex-wrap items-center justify-between gap-x-3 gap-y-1">
                        <p className="text-sm font-medium text-foreground">{r.company?.name ?? 'Your pro'}</p>
                        <StarsDisplay stars={r.stars} />
                    </div>
                    <p className="text-xs text-muted-foreground">
                        {r.on_the_pros_page ? (
                            <span className="whitespace-nowrap">{formatDate(r.created_at)}</span>
                        ) : (
                            <>
                                {r.service_title ?? 'A later job'} ·{' '}
                                <span className="whitespace-nowrap">{formatDate(r.created_at)}</span> · stays with this
                                job
                            </>
                        )}
                    </p>
                    {r.comment && (
                        <p className="mt-2 max-w-prose rounded-lg bg-muted/40 p-2.5 text-sm text-muted-foreground">
                            {r.comment}
                        </p>
                    )}
                </div>
            </CardContent>
        </Card>
    );
}
