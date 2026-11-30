import type { ReactElement } from 'react';
import { Star } from 'lucide-react';
import { Card, CardContent } from '@/components/ui/card';
import { cn } from '@/lib/utils';
import { STARS } from './types';

export default function ReviewCard({ rating, review }: { rating: number; review: string | null }): ReactElement {
    return (
        <Card>
            <CardContent className="py-4">
                <p className="text-xs font-medium tracking-wider text-muted-foreground uppercase">Your review</p>
                <div className="mt-2 flex gap-0.5">
                    {STARS.map((n) => (
                        <Star
                            key={n}
                            className={cn(
                                'h-4 w-4',
                                n <= rating ? 'fill-primary text-primary' : 'text-muted-foreground/40',
                            )}
                        />
                    ))}
                </div>
                {review ? <p className="mt-2 text-sm text-muted-foreground">{review}</p> : null}
            </CardContent>
        </Card>
    );
}
