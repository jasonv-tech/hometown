import type { ReactElement } from 'react';
import { Star } from 'lucide-react';
import { cn } from '@/lib/utils';

export function StarRating({ rating, size = 'md' }: { rating: number; size?: 'sm' | 'md' }): ReactElement {
    const sizeClass = size === 'sm' ? 'w-3.5 h-3.5' : 'w-5 h-5';
    return (
        <div className="flex items-center gap-0.5">
            {[1, 2, 3, 4, 5].map((i) => (
                <Star
                    key={i}
                    className={cn(
                        sizeClass,
                        i <= Math.round(rating) ? 'fill-primary text-primary' : 'fill-muted text-muted-foreground/30',
                    )}
                />
            ))}
        </div>
    );
}
