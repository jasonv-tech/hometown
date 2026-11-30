import type { ReactElement } from 'react';
import { Link } from '@inertiajs/react';
import { CalendarCheck, CalendarDays, Clock, MoreHorizontal, PauseCircle, PhoneCall, PlayCircle } from 'lucide-react';
import type { Confirmer } from '@/admin/patterns/confirm-dialog';
import { Badge } from '@/admin/ui/badge';
import { Button } from '@/admin/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/admin/ui/dropdown-menu';
import { toggleActive } from '@/admin/lib/toggle-active';
import type { Contractor } from './types';

interface ActionProps {
    contractor: Contractor;
    companyId: number | undefined;
    onToggle: () => Promise<void>;
}

/** On a phone, one menu, where the buttons wrapped into three rows. */
function MoreMenu({ contractor, companyId, onToggle }: ActionProps): ReactElement {
    const nameQuery = encodeURIComponent(contractor.first_name);
    return (
        <DropdownMenu modal={false}>
            <DropdownMenuTrigger asChild>
                <Button variant="outline" className="sm:hidden">
                    <MoreHorizontal className="size-4" /> More
                </Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent>
                {companyId ? (
                    <>
                        <DropdownMenuItem asChild>
                            <Link href={`/dashboard/v2/contractor-calendar?company_id=${String(companyId)}`}>
                                <CalendarDays /> Calendar
                            </Link>
                        </DropdownMenuItem>
                        <DropdownMenuItem asChild>
                            <Link href={`/dashboard/v2/contractor-availability?company_id=${String(companyId)}`}>
                                <Clock /> Availability
                            </Link>
                        </DropdownMenuItem>
                    </>
                ) : null}
                <DropdownMenuItem asChild>
                    <Link href={`/dashboard/v2/appointments?q=${nameQuery}`}>
                        <CalendarCheck /> All appointments
                    </Link>
                </DropdownMenuItem>
                <DropdownMenuSeparator />
                <DropdownMenuItem
                    tone={contractor.is_active ? 'destructive' : 'default'}
                    onSelect={() => void onToggle()}
                >
                    {contractor.is_active ? (
                        <>
                            <PauseCircle /> Suspend
                        </>
                    ) : (
                        <>
                            <PlayCircle /> Turn back on
                        </>
                    )}
                </DropdownMenuItem>
            </DropdownMenuContent>
        </DropdownMenu>
    );
}

function WideActions({ contractor, companyId, onToggle }: ActionProps): ReactElement {
    const nameQuery = encodeURIComponent(contractor.first_name);
    return (
        <div className="hidden items-center gap-2 sm:flex">
            {companyId ? (
                <>
                    <Button variant="outline" asChild>
                        <Link href={`/dashboard/v2/contractor-calendar?company_id=${String(companyId)}`}>
                            <CalendarDays className="size-3.5" /> Calendar
                        </Link>
                    </Button>
                    <Button variant="outline" asChild>
                        <Link href={`/dashboard/v2/contractor-availability?company_id=${String(companyId)}`}>
                            <Clock className="size-3.5" /> Availability
                        </Link>
                    </Button>
                </>
            ) : null}
            <Button variant="outline" asChild>
                <Link href={`/dashboard/v2/appointments?q=${nameQuery}`}>All appointments</Link>
            </Button>
            <Button variant={contractor.is_active ? 'destructive-outline' : 'primary'} onClick={() => void onToggle()}>
                {contractor.is_active ? (
                    <>
                        <PauseCircle className="size-3.5" /> Suspend
                    </>
                ) : (
                    <>
                        <PlayCircle className="size-3.5" /> Turn back on
                    </>
                )}
            </Button>
        </div>
    );
}

export function HeaderActions({
    contractor,
    companyId,
    confirm,
}: {
    contractor: Contractor;
    companyId: number | undefined;
    confirm: Confirmer['confirm'];
}): ReactElement {
    const toggle = (): Promise<void> => toggleActive(contractor, confirm);
    return (
        <div className="flex flex-wrap items-center gap-2">
            <Badge tone={contractor.is_active ? 'success' : 'destructive'}>
                {contractor.is_active ? 'Active' : 'Suspended'}
            </Badge>
            <Button asChild>
                <Link href={`/dashboard/v2/calls/new?company_id=${String(companyId ?? '')}`}>
                    <PhoneCall className="size-3.5" /> Book a job
                </Link>
            </Button>
            <MoreMenu contractor={contractor} companyId={companyId} onToggle={toggle} />
            <WideActions contractor={contractor} companyId={companyId} onToggle={toggle} />
        </div>
    );
}
