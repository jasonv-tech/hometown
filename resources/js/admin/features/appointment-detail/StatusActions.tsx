import type { ReactElement } from 'react';
import { ArrowRight, Ban, CheckCircle2, MoreHorizontal } from 'lucide-react';
import { Button } from '@/admin/ui/button';
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuTrigger } from '@/admin/ui/dropdown-menu';
import type { Transition } from './appointment';

/** The next steps as buttons; finishing early and the moves that end the booking wait behind More. */
export function StatusActions({
    transitions,
    laterDay,
    moving,
    onRun,
}: {
    transitions: Transition[];
    laterDay: boolean;
    moving: boolean;
    onRun: (t: Transition) => void;
}): ReactElement {
    // Finishing a job whose day has not come is the exception, not the next step.
    const early = transitions.filter((t) => laterDay && t.value === 'completed');
    const moves = transitions.filter((t) => !t.destructive && !early.includes(t));
    const endings = transitions.filter((t) => t.destructive);
    return (
        // On a phone a grid of two equal columns, so the buttons line up, and a last one alone takes the whole row;
        // wider, one row.
        <div className="grid w-full grid-cols-2 gap-2 sm:flex sm:w-auto sm:flex-wrap sm:items-center [&>:last-child:nth-child(odd)]:col-span-2">
            {/* The first next step is the one to take: filled, so it stands apart from More. */}
            {moves.map((t, i) => {
                const Icon = t.value === 'completed' ? CheckCircle2 : ArrowRight;
                return (
                    <Button
                        key={t.value}
                        variant={i === 0 ? 'primary' : 'outline'}
                        className="w-full sm:w-auto"
                        disabled={moving}
                        onClick={() => {
                            onRun(t);
                        }}
                    >
                        <Icon className="size-4" /> {t.label}
                    </Button>
                );
            })}
            {early.length + endings.length > 0 ? (
                <DropdownMenu>
                    <DropdownMenuTrigger asChild>
                        <Button
                            variant="outline"
                            className="w-full sm:w-auto"
                            aria-label="More actions"
                            disabled={moving}
                        >
                            <MoreHorizontal className="size-4" /> More
                        </Button>
                    </DropdownMenuTrigger>
                    <DropdownMenuContent align="end">
                        {early.map((t) => (
                            <DropdownMenuItem
                                key={t.value}
                                onSelect={() => {
                                    onRun(t);
                                }}
                            >
                                <CheckCircle2 /> {t.label}
                            </DropdownMenuItem>
                        ))}
                        {endings.map((t) => (
                            <DropdownMenuItem
                                key={t.value}
                                tone="destructive"
                                onSelect={() => {
                                    onRun(t);
                                }}
                            >
                                <Ban /> {t.label}
                            </DropdownMenuItem>
                        ))}
                    </DropdownMenuContent>
                </DropdownMenu>
            ) : null}
        </div>
    );
}
