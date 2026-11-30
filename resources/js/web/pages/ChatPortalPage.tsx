import { useEffect, useState, type ReactElement } from 'react';
import PortalLayout from '@/layouts/PortalLayout';
import MigrationLoader from '@/components/MigrationLoader';
import ImageLightbox from '@/components/chat/ImageLightbox';
import DropZone from '@/components/chat/DropZone';
import ChatMessageList from '@/components/chat/ChatMessageList';
// The one picker both chats use: it reads times sent as text as well as labelled slots.
import TimeSlotBooker from '@/components/chat/TimeSlotBooker';
import type { ChatAttachment, ChatThread } from '@/hooks/chat/types';
import { usePortalChat, type PortalChat } from '@/hooks/chat/usePortalChat';
import { useImageUpload, type UseImageUploadReturn } from '@/hooks/useImageUpload';
import type { ProfileContext, User } from '@/types/user';
import ChatComposer, { MAX_IMAGES } from '@/web/components/chat-portal/ChatComposer';
import ChatHeader from '@/web/components/chat-portal/ChatHeader';
import ChatSidebar from '@/web/components/chat-portal/ChatSidebar';
import EmptyState from '@/web/components/chat-portal/EmptyState';
import SchedulingSuccessModal from '@/web/components/chat-portal/SchedulingSuccessModal';
import TrustBanner from '@/web/components/chat-portal/TrustBanner';
import { useImageHint } from '@/components/chat/useImageHint';
import {
    useMigrationArrival,
    useMigrationRestore,
    type MigrationArrival,
} from '@/web/components/chat-portal/useMigrationWelcome';
import { usePersonalizedPrompts, type PersonalizedPrompts } from '@/web/components/chat-portal/usePersonalizedPrompts';
import { ReviewsModal } from '@/web/components/landing/chat-modals/ReviewsModal';

interface Lightbox {
    images: ChatAttachment[];
    index: number;
}

/** The page owns the scrolling: neither the body nor the document moves while the chat is open. */
function useLockedPageScroll(): void {
    useEffect(() => {
        const prevBody = document.body.style.overflow;
        const prevHtml = document.documentElement.style.overflow;
        document.body.style.overflow = 'hidden';
        document.documentElement.style.overflow = 'hidden';
        return () => {
            document.body.style.overflow = prevBody;
            document.documentElement.style.overflow = prevHtml;
        };
    }, []);
}

function JumpToLatest({ count, onJump }: { count: number; onJump: () => void }): ReactElement {
    return (
        <div className="absolute right-4 bottom-28 z-20 sm:right-8">
            <button
                type="button"
                onClick={onJump}
                className="rounded-full bg-primary px-3 py-2 text-xs font-semibold text-primary-foreground shadow-lg transition-all hover:bg-[#D3AA2C] sm:text-sm"
            >
                {count} new message{count > 1 ? 's' : ''} - Jump to latest
            </button>
        </div>
    );
}

function Conversation({
    chat,
    onOpenLightbox,
    onShowReviews,
}: {
    chat: PortalChat;
    onOpenLightbox: (images: ChatAttachment[], index: number) => void;
    onShowReviews: () => void;
}): ReactElement {
    const times = chat.scheduling.proposed_times ?? [];
    return (
        <>
            <TrustBanner onClick={onShowReviews} />
            <ChatMessageList
                messages={chat.messages}
                isAITyping={chat.isAITyping}
                mode="portal"
                messagesEndRef={chat.messagesEndRef}
                showTimeoutWarning={chat.aiTimeoutWarning}
                onOpenLightbox={onOpenLightbox}
                onHometownClick={onShowReviews}
            >
                {times.length > 0 && !chat.scheduling.scheduling_complete && (
                    <TimeSlotBooker
                        times={times}
                        contractor={chat.scheduling.selected_option}
                        onSelect={(slot) => {
                            void chat.sendMessage(`Yes, book the appointment for ${slot.time_label}`);
                        }}
                        isLoading={chat.isLoading}
                    />
                )}
            </ChatMessageList>
        </>
    );
}

function Notices({ arrival }: { arrival: MigrationArrival }): ReactElement {
    return (
        <>
            <MigrationLoader isVisible={arrival.showMigrationLoader} />
            {arrival.successMessage ? (
                <div className="animate-slideDown fixed top-5 right-5 z-[10000] rounded-xl bg-green-500 px-6 py-4 text-white shadow-md">
                    {arrival.successMessage}
                </div>
            ) : null}
        </>
    );
}

/** The scrolling conversation, where photos can be dropped, with the jump to unread messages. */
function ConversationArea({
    chat,
    imageUpload,
    prompts,
    onOpenLightbox,
    onShowReviews,
}: {
    chat: PortalChat;
    imageUpload: UseImageUploadReturn;
    prompts: PersonalizedPrompts;
    onOpenLightbox: (images: ChatAttachment[], index: number) => void;
    onShowReviews: () => void;
}): ReactElement {
    const { messagesContainerRef, handleMessagesScroll } = chat;
    const showSuggestions =
        chat.messages.length === 0 && !chat.hasInputInteraction && chat.inputMessage.trim().length === 0;
    const full = chat.isLoading || imageUpload.selectedImages.length >= MAX_IMAGES;
    return (
        <>
            <DropZone
                onDrop={(files) => void imageUpload.handleImageSelect(files)}
                disabled={!chat.canUploadImages || full}
                className="flex min-h-0 flex-1 flex-col overflow-hidden"
            >
                <div
                    ref={messagesContainerRef}
                    onScroll={handleMessagesScroll}
                    className="min-h-0 flex-1 space-y-4 overflow-y-auto overscroll-contain p-4 sm:p-6"
                    role="log"
                    aria-live="polite"
                >
                    {chat.messages.length === 0 ? (
                        <EmptyState
                            showSuggestions={showSuggestions}
                            hasLocationData={prompts.hasLocationData}
                            isLoadingPrompts={prompts.isLoading}
                            prompts={prompts.prompts}
                            onSelectPrompt={(prompt) => {
                                chat.setInputMessage(prompt.fullPrompt);
                                chat.setHasInputInteraction(true);
                            }}
                        />
                    ) : (
                        <Conversation chat={chat} onOpenLightbox={onOpenLightbox} onShowReviews={onShowReviews} />
                    )}
                </div>
            </DropZone>
            {!chat.isUserNearBottom && chat.pendingNewMessages > 0 && (
                <JumpToLatest count={chat.pendingNewMessages} onJump={chat.jumpToLatest} />
            )}
        </>
    );
}

/** The booking's success modal and the photo viewer, drawn over the conversation when open. */
function Overlays({
    chat,
    lightbox,
    onCloseLightbox,
}: {
    chat: PortalChat;
    lightbox: Lightbox | null;
    onCloseLightbox: () => void;
}): ReactElement {
    return (
        <>
            {chat.showSuccessModal && (
                <SchedulingSuccessModal
                    appointmentId={chat.scheduling.appointment_id}
                    contractorThreadId={chat.scheduling.contractor_thread_id}
                    onClose={() => {
                        chat.setShowSuccessModal(false);
                    }}
                />
            )}
            {lightbox && lightbox.images.length > 0 && (
                <ImageLightbox images={lightbox.images} initialIndex={lightbox.index} onClose={onCloseLightbox} />
            )}
        </>
    );
}

function PortalSidebar({
    chat,
    user,
    open,
    setOpen,
}: {
    chat: PortalChat;
    user: User | null;
    open: boolean;
    setOpen: (open: boolean) => void;
}): ReactElement {
    return (
        <ChatSidebar
            open={open}
            onClose={() => {
                setOpen(false);
            }}
            onNewChat={() => {
                chat.startNewChat();
                setOpen(false);
            }}
            chats={chat.chats}
            actions={{
                currentId: chat.currentChat?.id,
                isContractor: chat.isContractor,
                onPick: (c) => {
                    void chat.loadMessages(c.id, c);
                    setOpen(false);
                },
            }}
            availability={chat.earlyAvailability}
            user={user}
        />
    );
}

export default function ChatPortalPage({
    user = null,
    initialChats = [],
    profileContext = null,
}: {
    user?: User | null;
    initialChats?: ChatThread[];
    profileContext?: ProfileContext | null;
}): ReactElement {
    const arrival = useMigrationArrival();
    const chat = usePortalChat({ user, initialChats, onMigrated: arrival.onMigrated });
    useMigrationRestore(arrival, chat.loadMessages);
    const imageUpload = useImageUpload({ maxImages: MAX_IMAGES });
    const hint = useImageHint(chat.messages);
    const prompts = usePersonalizedPrompts();
    useLockedPageScroll();

    const [sidebarOpen, setSidebarOpen] = useState(false);
    const [showReviews, setShowReviews] = useState(false);
    const [lightbox, setLightbox] = useState<Lightbox | null>(null);

    return (
        <PortalLayout user={user} profileContext={profileContext} currentPage="chat-portal" fullWidth>
            <div className="relative flex min-h-0 flex-1 flex-col overflow-hidden">
                <Notices arrival={arrival} />
                <PortalSidebar chat={chat} user={user} open={sidebarOpen} setOpen={setSidebarOpen} />

                <section
                    aria-label="Chat conversation"
                    className="relative flex min-h-0 min-w-0 flex-1 flex-col overflow-hidden"
                >
                    <ChatHeader
                        chat={chat.currentChat}
                        chatCount={chat.chats.length}
                        isAITyping={chat.isAITyping}
                        onOpenHistory={() => {
                            setSidebarOpen(true);
                        }}
                    />
                    <ConversationArea
                        chat={chat}
                        imageUpload={imageUpload}
                        prompts={prompts}
                        onOpenLightbox={(images, index) => {
                            setLightbox({ images, index });
                        }}
                        onShowReviews={() => {
                            setShowReviews(true);
                        }}
                    />
                    <Overlays
                        chat={chat}
                        lightbox={lightbox}
                        onCloseLightbox={() => {
                            setLightbox(null);
                        }}
                    />
                    <ChatComposer chat={chat} imageUpload={imageUpload} hint={hint} placeholder={prompts.placeholder} />
                </section>

                {/* The site's one reviews modal: the Google rating and its count, and nothing nobody measured. */}
                {showReviews && (
                    <ReviewsModal
                        onClose={() => {
                            setShowReviews(false);
                        }}
                    />
                )}
            </div>
        </PortalLayout>
    );
}
