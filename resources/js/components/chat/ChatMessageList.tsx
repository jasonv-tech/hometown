import type { ReactElement } from 'react';
import React from 'react';
import { Bot, User as UserIcon } from 'lucide-react';
import { MarkdownText } from '@/utils/parseMarkdown.jsx';
import MessageImageGrid from './MessageImageGrid';
import type { ChatAttachment, ChatMessage } from '@/hooks/chat/types';

/*  Types                                                                     */

type Attachment = ChatAttachment;
type MessageData = ChatMessage;

interface ChatMessageListProps {
    messages: MessageData[];
    isAITyping: boolean;
    /** "guest" uses msg.role to detect AI; "portal" uses !msg.user_id */
    mode: 'guest' | 'portal';
    /** Ref to an empty div for scroll-to-bottom */
    messagesEndRef: React.RefObject<HTMLDivElement>;
    /** Show timeout warning in typing indicator */
    showTimeoutWarning?: boolean | undefined;
    /** Called when user clicks on a message image (portal mode) */
    onOpenLightbox?: ((images: Attachment[], index: number) => void) | undefined;
    /** Called when user clicks the trust banner or "Hometown" link */
    onHometownClick?: (() => void) | undefined;
    /** Optional extra content rendered after messages (e.g. TimeSlotBooker) */
    children?: React.ReactNode | undefined;
}

type Look = 'ai' | 'guest' | 'portal';

/** Avatar, bubble and time colors for the assistant, a guest, and a signed-in customer. */
const LOOKS: Record<Look, { avatar: string; icon: string; bubble: string; time: string }> = {
    ai: {
        avatar: 'bg-primary',
        icon: 'text-primary-foreground',
        bubble: 'border border-border bg-muted text-foreground',
        time: 'text-muted-foreground',
    },
    guest: { avatar: 'bg-info', icon: 'text-white', bubble: 'bg-info text-white', time: 'text-white/70' },
    portal: {
        avatar: 'bg-primary',
        icon: 'text-primary-foreground',
        bubble: 'bg-primary text-primary-foreground',
        time: 'text-primary-foreground/70',
    },
};

/** Notes the assistant writes for itself never reach the screen. */
function isSystemNote(message: MessageData, isAI: boolean): boolean {
    const text = message.content.trim().toUpperCase();
    return isAI && (text.startsWith('SYSTEM EVENT') || text.includes('CONTEXT SYNC'));
}

function ScanOverlay(): ReactElement {
    return (
        <>
            <div className="animate-image-scan absolute inset-0 rounded-lg" />
            <div
                className="absolute inset-0 rounded-lg"
                style={{
                    background:
                        'linear-gradient(180deg, transparent 0%, rgba(59, 130, 246, 0.3) 50%, transparent 100%)',
                    animation: 'scanLines 1s ease-in-out infinite',
                    pointerEvents: 'none',
                }}
            />
            <div className="pointer-events-none absolute inset-0 flex items-center justify-center">
                <div className="flex items-center gap-2 rounded-full bg-primary px-3 py-1.5 text-xs font-medium text-primary-foreground md:text-sm">
                    <div className="h-2 w-2 animate-pulse rounded-full bg-white" />
                    Analyzing...
                </div>
            </div>
        </>
    );
}

/** A guest's photos as they were picked, before the server has them; scanned while the assistant looks. */
function GuestPreviews({
    images,
    analyzing,
}: {
    images: { name: string; preview: string }[];
    analyzing: boolean;
}): ReactElement {
    return (
        <div className="mt-2 grid grid-cols-2 gap-2 md:mt-3">
            {images.map((img, idx) => (
                <div
                    key={img.preview}
                    className={`relative overflow-hidden rounded-lg ${analyzing ? 'image-analyzing' : ''}`}
                >
                    <img
                        src={img.preview}
                        alt={`Upload ${String(idx + 1)}`}
                        className="max-h-32 rounded-lg object-cover md:max-h-48"
                    />
                    {analyzing && <ScanOverlay />}
                </div>
            ))}
        </div>
    );
}

interface MessageProps {
    message: MessageData;
    isAI: boolean;
    /** The customer's last message, while the assistant answers: its photos show as being looked at. */
    analyzing: boolean;
    mode: 'guest' | 'portal';
    onOpenLightbox?: ((images: Attachment[], index: number) => void) | undefined;
    onHometownClick?: (() => void) | undefined;
}

function Body({ message, isAI, analyzing, onOpenLightbox, onHometownClick }: MessageProps): ReactElement {
    const attachments = message.attachments ?? [];
    const guestImages = message.images ?? [];
    const streaming = isAI && message.metadata?.['isStreaming'] === true;
    return (
        <>
            {attachments.length > 0 && (
                <div className="mb-2">
                    <MessageImageGrid
                        images={attachments}
                        onImageClick={(index) => onOpenLightbox?.(attachments, index)}
                        showAnalyzing={analyzing}
                    />
                </div>
            )}
            {guestImages.length > 0 && <GuestPreviews images={guestImages} analyzing={analyzing} />}
            {message.content && (
                <span className="inline">
                    <MarkdownText text={message.content} onHometownClick={onHometownClick} />
                    {streaming && (
                        <span
                            className="ml-1 inline-block h-[16px] w-[8px] animate-pulse bg-current align-middle"
                            aria-hidden="true"
                        />
                    )}
                </span>
            )}
        </>
    );
}

function Message(props: MessageProps): ReactElement | null {
    const { message, isAI, mode } = props;
    if (isSystemNote(message, isAI)) return null;
    const look = LOOKS[isAI ? 'ai' : mode];
    return (
        <div className={`flex ${isAI ? 'justify-start' : 'justify-end'} px-2`}>
            <div
                className={`flex max-w-[90%] items-start space-x-2 md:max-w-3xl md:space-x-3 ${
                    isAI ? '' : 'flex-row-reverse space-x-reverse'
                }`}
            >
                <div
                    className={`flex h-8 w-8 flex-shrink-0 items-center justify-center rounded-full md:h-10 md:w-10 ${look.avatar}`}
                >
                    {isAI ? (
                        <Bot className={`h-4 w-4 md:h-5 md:w-5 ${look.icon}`} />
                    ) : (
                        <UserIcon className={`h-4 w-4 md:h-5 md:w-5 ${look.icon}`} />
                    )}
                </div>
                <div className={`rounded-xl p-3 md:rounded-2xl md:p-4 ${look.bubble}`}>
                    <Body {...props} />
                    <p className={`mt-1 text-xs md:mt-2 md:text-xs ${look.time}`}>
                        {new Date(message.created_at).toLocaleTimeString('en-US', {
                            hour: 'numeric',
                            minute: '2-digit',
                        })}
                    </p>
                </div>
            </div>
        </div>
    );
}

/*  Typing indicator                                                          */

function TypingIndicator({ showWarning = false }: { showWarning?: boolean }) {
    return (
        <div className="flex justify-start px-2">
            <div className="flex max-w-[90%] items-start space-x-2 md:max-w-3xl md:space-x-3">
                <div
                    className={`flex h-8 w-8 flex-shrink-0 items-center justify-center rounded-full md:h-10 md:w-10 ${
                        showWarning ? 'bg-warning' : 'bg-primary'
                    }`}
                >
                    <Bot
                        className={`h-4 w-4 md:h-5 md:w-5 ${showWarning ? 'text-white' : 'text-primary-foreground'}`}
                    />
                </div>
                <div
                    className={`rounded-xl border p-3 md:rounded-2xl md:p-4 ${
                        showWarning ? 'border-border bg-muted' : 'border-border bg-muted'
                    }`}
                >
                    {showWarning ? (
                        <div className="flex flex-col gap-1">
                            <div className="flex items-center gap-2">
                                <div className="flex space-x-1">
                                    <div
                                        className="h-2 w-2 animate-bounce rounded-full bg-warning"
                                        style={{ animationDelay: '0ms' }}
                                    />
                                    <div
                                        className="h-2 w-2 animate-bounce rounded-full bg-warning"
                                        style={{ animationDelay: '150ms' }}
                                    />
                                    <div
                                        className="h-2 w-2 animate-bounce rounded-full bg-warning"
                                        style={{ animationDelay: '300ms' }}
                                    />
                                </div>
                                <span className="text-sm font-medium text-warning-ink">Still working on it…</span>
                            </div>
                            <p className="text-xs text-warning-ink">
                                This is taking longer than usual. Thanks for your patience!
                            </p>
                        </div>
                    ) : (
                        <div className="flex space-x-2">
                            <div
                                className="h-2 w-2 animate-bounce rounded-full bg-muted-foreground"
                                style={{ animationDelay: '0ms' }}
                            />
                            <div
                                className="h-2 w-2 animate-bounce rounded-full bg-muted-foreground"
                                style={{ animationDelay: '150ms' }}
                            />
                            <div
                                className="h-2 w-2 animate-bounce rounded-full bg-muted-foreground"
                                style={{ animationDelay: '300ms' }}
                            />
                        </div>
                    )}
                </div>
            </div>
        </div>
    );
}

/*  Main list component                                                       */

export default function ChatMessageList({
    messages,
    isAITyping,
    mode,
    messagesEndRef,
    showTimeoutWarning = false,
    onOpenLightbox,
    onHometownClick,
    children,
}: ChatMessageListProps): ReactElement {
    return (
        <div className="space-y-3 md:space-y-4">
            {messages.map((msg, index) => {
                const isAI = mode === 'guest' ? msg.role === 'assistant' : !msg.user_id;
                return (
                    <Message
                        key={msg.id}
                        message={msg}
                        isAI={isAI}
                        analyzing={!isAI && isAITyping && index === messages.length - 1}
                        mode={mode}
                        onOpenLightbox={onOpenLightbox}
                        onHometownClick={onHometownClick}
                    />
                );
            })}
            {isAITyping && <TypingIndicator showWarning={showTimeoutWarning} />}
            {children}
            <div ref={messagesEndRef} />
        </div>
    );
}
