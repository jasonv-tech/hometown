import { useEffect, useRef, useState, type ReactElement } from 'react';
import ChatInput from '@/components/chat/ChatInput';
import ChatMessageList from '@/components/chat/ChatMessageList';
import ChatRobotAvatar from '@/components/chat/ChatRobotAvatar';
import { useImageHint } from '@/components/chat/useImageHint';
import { readSaved, save } from '@/lib/savedChoice';
import ImageHintPopup from '@/web/components/ImageHintPopup';
import { DrawerHeader, Trigger } from './guest-chat/FloatingParts';
import { GuestChatModals, useGuestChatGate, withGuestSession, type GuestChatGate } from './guest-chat/useGuestChatGate';

const FIRST_NUDGE_DELAY_MS = 30 * 1000;
const TOOLTIP_KEY = 'homie_chat_tooltip_seen';
const STARTERS = [
    'Hi, I need someone to fix a leaky faucet',
    'Hi, I need an AC tune-up for the summer',
    'Hi, I need someone to install tile in my bathroom',
    'Hi, I have a wiring issue I need repaired',
];

/** The drawer's life: open on a ?msg= link, Escape closes it, the page under it does not scroll, focus moves with it. */
function useDrawer(drawerRef: React.RefObject<HTMLElement>, triggerRef: React.RefObject<HTMLButtonElement>) {
    const [isOpen, setIsOpen] = useState(() => Boolean(new URLSearchParams(window.location.search).get('msg')));

    useEffect(() => {
        if (!isOpen) return;
        const handler = (e: KeyboardEvent) => {
            if (e.key === 'Escape') setIsOpen(false);
        };
        window.addEventListener('keydown', handler);
        return () => {
            window.removeEventListener('keydown', handler);
        };
    }, [isOpen]);

    useEffect(() => {
        document.body.style.overflow = isOpen ? 'hidden' : '';
        if (isOpen) drawerRef.current?.focus();
        else triggerRef.current?.focus();
        return () => {
            document.body.style.overflow = '';
        };
    }, [isOpen, drawerRef, triggerRef]);

    return { isOpen, setIsOpen };
}

/** The first nudge, half a minute in, once per visitor. */
function useFirstNudge(): [boolean, () => void] {
    const [showTooltip, setShowTooltip] = useState(false);
    useEffect(() => {
        if (readSaved(TOOLTIP_KEY) === '1') return;
        const t = window.setTimeout(() => {
            setShowTooltip(true);
        }, FIRST_NUDGE_DELAY_MS);
        return () => {
            window.clearTimeout(t);
        };
    }, []);
    const seen = (): void => {
        setShowTooltip(false);
        save(TOOLTIP_KEY, '1');
    };
    return [showTooltip, seen];
}

function Welcome({ onPick }: { onPick: (text: string) => void }): ReactElement {
    return (
        <div className="flex h-full flex-col items-center justify-center text-center">
            <ChatRobotAvatar />
            <h3 className="mt-4 text-lg font-semibold tracking-tight text-foreground">Hi, I&rsquo;m Homie.</h3>
            <p className="mt-2 max-w-xs text-sm text-muted-foreground">
                Describe the service you need (ceiling fan replacement in 39531, AC making strange sounds, etc).
                I&rsquo;ll find a verified local pro and book the appointment.
            </p>
            <div className="mt-5 flex flex-wrap items-center justify-center gap-1.5">
                {STARTERS.map((p) => (
                    <button
                        key={p}
                        type="button"
                        onClick={() => {
                            onPick(p);
                        }}
                        className="rounded-full border border-border bg-background px-3 py-1.5 text-xs text-foreground transition-colors hover:bg-muted"
                    >
                        {p}
                    </button>
                ))}
            </div>
        </div>
    );
}

function Notices({ gate }: { gate: GuestChatGate }): ReactElement {
    const { chat } = gate;
    return (
        <>
            {chat.showSavePrompt && !gate.showAuthModal && (
                <div className="mt-4 rounded-2xl border border-border bg-background p-4 text-center shadow-sm">
                    <p className="text-sm font-semibold text-foreground">Keep this conversation</p>
                    <p className="mt-1 text-xs text-muted-foreground">
                        Create a free account to keep this conversation and finish booking.
                    </p>
                    <a
                        href={withGuestSession('/register', chat.sessionId)}
                        className="mt-3 inline-flex w-full items-center justify-center rounded-xl bg-primary px-4 py-2.5 text-sm font-semibold text-primary-foreground transition-colors hover:bg-[#D3AA2C]"
                    >
                        Create free account
                    </a>
                </div>
            )}
            {gate.imageLimitReached && (
                <div className="mt-4 rounded-xl border border-border bg-muted px-4 py-3 text-center text-xs text-orange-700">
                    You&rsquo;ve reached the 5-image limit for guest chats.{' '}
                    <a href="/register" className="font-semibold underline">
                        Create a free account
                    </a>{' '}
                    for unlimited uploads.
                </div>
            )}
        </>
    );
}

function Composer({ gate, isOpen }: { gate: GuestChatGate; isOpen: boolean }): ReactElement {
    const { chat, imageUpload, isDisabled } = gate;
    const hint = useImageHint(chat.messages, isOpen);
    return (
        <div className="shrink-0 border-t border-border bg-background p-3 sm:rounded-b-3xl">
            <div className="relative">
                <ImageHintPopup
                    show={hint.showImageHint}
                    onDismiss={hint.dismissImageHint}
                    closingHint={hint.closingHint}
                />
                <ChatInput
                    value={chat.inputMessage}
                    onChange={chat.setInputMessage}
                    onSend={gate.handleSend}
                    onKeyPress={gate.handleKeyPress}
                    isLoading={chat.isLoading}
                    disabled={isDisabled}
                    placeholder={isDisabled ? 'Sign up to continue' : 'Describe what you need'}
                    selectedImages={imageUpload.selectedImages}
                    onImageSelect={(files) => void imageUpload.handleImageSelect(files)}
                    onRemoveImage={imageUpload.removeImage}
                    canAddMoreImages={imageUpload.canAddMore && !gate.imageLimitReached}
                    uploadError={imageUpload.uploadError}
                    simple
                    dataSeoSend
                />
            </div>
            <p className="mt-2 text-center text-[11px] text-muted-foreground">
                Free for homeowners. By chatting you agree to our{' '}
                <a href="/terms" className="underline">
                    Terms
                </a>
                .
            </p>
        </div>
    );
}

/** Homie in a bubble at the corner of the landing page, once the hero's own chat has scrolled away. */
export function HomieFloatingChat({ hidden = false }: { hidden?: boolean }): ReactElement {
    const drawerRef = useRef<HTMLElement>(null);
    const triggerRef = useRef<HTMLButtonElement>(null);
    const { isOpen, setIsOpen } = useDrawer(drawerRef, triggerRef);
    const [showTooltip, tooltipSeen] = useFirstNudge();
    const gate = useGuestChatGate();
    const { chat, imageUpload } = gate;
    const { messagesContainerRef, messagesEndRef } = chat;
    const close = (): void => {
        setIsOpen(false);
    };

    return (
        <>
            <Trigger
                triggerRef={triggerRef}
                isOpen={isOpen}
                hidden={hidden}
                showTooltip={showTooltip}
                onToggle={() => {
                    if (!isOpen) tooltipSeen();
                    setIsOpen(!isOpen);
                }}
            />
            {isOpen && (
                <button
                    type="button"
                    tabIndex={-1}
                    aria-label="Close chat"
                    className="fixed inset-0 z-40 bg-black/40 transition-opacity sm:bg-transparent"
                    onClick={close}
                />
            )}
            <aside
                ref={drawerRef}
                role="dialog"
                aria-modal="true"
                aria-label="Homie scheduling chat assistant"
                tabIndex={-1}
                className={`fixed inset-x-0 top-auto bottom-0 z-50 flex h-[82dvh] max-h-[calc(100dvh-3rem)] flex-col rounded-t-3xl border-t border-border bg-card shadow-md transition-transform duration-300 ease-out outline-none sm:inset-x-auto sm:top-auto sm:right-6 sm:bottom-6 sm:h-[680px] sm:max-h-[calc(100vh-2rem)] sm:w-[420px] sm:rounded-3xl sm:border sm:border-border ${
                    isOpen
                        ? 'translate-y-0 opacity-100'
                        : 'pointer-events-none translate-y-full opacity-0 sm:translate-y-4'
                }`}
            >
                <DrawerHeader gate={gate} onClose={close} />
                <div
                    ref={messagesContainerRef}
                    className={`min-h-0 flex-1 overflow-y-auto px-3 py-4 sm:px-5 ${imageUpload.isDragging ? 'ring-2 ring-ring ring-inset' : ''}`}
                    {...imageUpload.dragHandlers}
                >
                    {chat.messages.length > 0 ? (
                        <ChatMessageList
                            messages={chat.messages}
                            isAITyping={chat.isAITyping}
                            mode="guest"
                            messagesEndRef={messagesEndRef}
                            onHometownClick={() => {
                                gate.setShowReviewsModal(true);
                            }}
                        />
                    ) : (
                        <Welcome onPick={chat.setInputMessage} />
                    )}
                    <Notices gate={gate} />
                </div>
                <Composer gate={gate} isOpen={isOpen} />
            </aside>
            <GuestChatModals gate={gate} sessionId={chat.sessionId} />
        </>
    );
}
