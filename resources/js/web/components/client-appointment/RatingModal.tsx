import { useState, type ReactElement } from 'react';
import { CheckCircle2, Loader2, Star } from 'lucide-react';
import { toast } from 'sonner';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Textarea } from '@/components/ui/textarea';
import { cn } from '@/lib/utils';
import { rateAppointment } from './requests';
import { STARS } from './types';

function StarPicker({ stars, onPick }: { stars: number; onPick: (n: number) => void }): ReactElement {
    return (
        <div className="flex gap-1 py-2" role="radiogroup" aria-label="Stars">
            {STARS.map((n) => (
                <button
                    key={n}
                    type="button"
                    role="radio"
                    aria-checked={stars === n}
                    onClick={() => {
                        onPick(n);
                    }}
                    aria-label={`${String(n)} star${n === 1 ? '' : 's'}`}
                    className="rounded-md p-1 transition-transform focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                >
                    <Star
                        className={cn('h-8 w-8', n <= stars ? 'fill-primary text-primary' : 'text-muted-foreground/50')}
                    />
                </button>
            ))}
        </div>
    );
}

export default function RatingModal({
    appointmentId,
    goesPublic,
    onClose,
}: {
    appointmentId: number;
    goesPublic: boolean;
    onClose: () => void;
}): ReactElement {
    const [stars, setStars] = useState(5);
    const [comment, setComment] = useState('');
    const [busy, setBusy] = useState(false);
    const submit = async (): Promise<void> => {
        setBusy(true);
        const result = await rateAppointment(appointmentId, stars, comment.trim());
        setBusy(false);
        if (!result.ok) {
            toast.error(result.message ?? 'We couldn’t save your rating. Try again.');
            return;
        }
        toast.success(
            result.keptEarlier
                ? 'Thanks. We saved your rating. Your earlier review of this pro stays the one others see.'
                : 'Thanks for your review.',
        );
        setTimeout(() => {
            window.location.reload();
        }, 400);
    };
    return (
        <Dialog
            open
            onOpenChange={(open) => {
                if (!open) onClose();
            }}
        >
            <DialogContent className="max-w-md">
                <DialogHeader>
                    <DialogTitle>Leave a review</DialogTitle>
                    <DialogDescription>
                        {goesPublic
                            ? 'Your rating shows on the pro’s public page.'
                            : 'You reviewed this pro before, and that review is the one others see. This one is kept with this appointment.'}
                    </DialogDescription>
                </DialogHeader>
                <StarPicker stars={stars} onPick={setStars} />
                <Textarea
                    value={comment}
                    onChange={(e) => {
                        setComment(e.target.value);
                    }}
                    maxLength={2000}
                    aria-label="Your review"
                    placeholder="What went well, or what could have gone better (optional)"
                />
                <DialogFooter>
                    <Button type="button" variant="outline" onClick={onClose}>
                        Not now
                    </Button>
                    <Button type="button" onClick={() => void submit()} disabled={busy} className="gap-1">
                        {busy ? <Loader2 className="h-4 w-4 animate-spin" /> : <CheckCircle2 className="h-4 w-4" />}
                        Send review
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
