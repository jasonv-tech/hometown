import type { ReactElement } from 'react';
import { IconChevronLeft } from '@/components/icons';
import { Button } from '@/components/ui/button';
import { TextsOffBadge } from '@/web/components/shared/TextsOff';
import { UserAvatarButton } from '@/web/components/social/UserAvatarButton';
import { clientName, jobLine, textsOff, type Thread } from './threads';

export default function ConversationHeader({ thread, onBack }: { thread: Thread; onBack: () => void }): ReactElement {
    return (
        <div className="flex items-center gap-3 border-b border-border px-4 py-3 sm:px-6">
            <button
                type="button"
                onClick={onBack}
                className="flex size-10 shrink-0 items-center justify-center rounded-lg text-muted-foreground transition-colors hover:bg-muted md:hidden"
                aria-label="Back to conversations"
            >
                <IconChevronLeft size={18} stroke={1.75} />
            </button>
            <UserAvatarButton
                userId={thread.client?.id ?? null}
                name={clientName(thread)}
                avatarUrl={thread.client?.profile_picture}
                size="md"
            />
            <div className="min-w-0 flex-1">
                <p className="flex min-w-0 items-center gap-2">
                    <span className="truncate text-sm font-medium text-foreground">{clientName(thread)}</span>
                    {textsOff(thread) && <TextsOffBadge />}
                </p>
                <p className="truncate text-xs text-muted-foreground">{jobLine(thread)}</p>
            </div>
            {thread.appointment && (
                <Button asChild variant="outline" size="sm" className="shrink-0">
                    <a href={`/portal/contractor/projects/${String(thread.appointment.id)}`}>Open job</a>
                </Button>
            )}
        </div>
    );
}
