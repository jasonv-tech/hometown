import { lazy, Suspense, useState, type KeyboardEvent, type ReactElement } from 'react';
import { useGuestChat, type AuthReason, type GuestChat } from '@/hooks/useChat';
import { useImageUpload, type UseImageUploadReturn } from '@/hooks/useImageUpload';
import { AuthModal } from '../chat-modals/AuthModal';
import { RegisteredUserModal } from '../chat-modals/RegisteredUserModal';

// Opened on a click: its code loads then, not with the page.
const ReviewsModal = lazy(() => import('../chat-modals/ReviewsModal').then((m) => ({ default: m.ReviewsModal })));

const MAX_IMAGES = 5;

export interface GuestChatGate {
    chat: GuestChat;
    imageUpload: UseImageUploadReturn;
    showAuthModal: boolean;
    authReason: AuthReason;
    hasAccountBlocked: boolean;
    imageLimitReached: boolean;
    showReviewsModal: boolean;
    setShowAuthModal: (show: boolean) => void;
    setShowReviewsModal: (show: boolean) => void;
    /** Only a sign-up the conversation asked for, or an account that must sign in, closes the box. */
    isDisabled: boolean;
    handleSend: () => void;
    handleKeyPress: (e: KeyboardEvent) => void;
}

/**
 * The guest chat with what stops it: the sign-up a booking needs, an email that already has an account, and the photo
 * limit. Not gated on the save prompt, which flips on the third reply whatever the conversation is doing. More in
 * docs/internal/audit/HomieFloatingChat.tsx.md.
 */
export function useGuestChatGate(): GuestChatGate {
    const [showAuthModal, setShowAuthModal] = useState(false);
    const [authReason, setAuthReason] = useState<AuthReason>('booking');
    const [hasAccountBlocked, setHasAccountBlocked] = useState(false);
    const [imageLimitReached, setImageLimitReached] = useState(false);
    const [showReviewsModal, setShowReviewsModal] = useState(false);
    const chat = useGuestChat({
        onRequireAuth: (reason) => {
            setAuthReason(reason);
            setShowAuthModal(true);
        },
        onAccountBlocked: () => {
            setHasAccountBlocked(true);
        },
        onImageLimitReached: () => {
            setImageLimitReached(true);
        },
    });
    const imageUpload = useImageUpload({ maxImages: MAX_IMAGES });
    const isDisabled = showAuthModal || hasAccountBlocked;

    const handleSend = (): void => {
        if (isDisabled) return;
        const images = [...imageUpload.selectedImages];
        imageUpload.clearImages();
        void chat.sendMessage(images);
    };

    return {
        chat,
        imageUpload,
        showAuthModal,
        authReason,
        hasAccountBlocked,
        imageLimitReached,
        showReviewsModal,
        setShowAuthModal,
        setShowReviewsModal,
        isDisabled,
        handleSend,
        handleKeyPress: (e: KeyboardEvent) => {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                handleSend();
            }
        },
    };
}

/** The sign-up, the "you already have an account" stop, and the reviews. */
export function GuestChatModals({ gate, sessionId }: { gate: GuestChatGate; sessionId: string }): ReactElement {
    return (
        <>
            {gate.showAuthModal && (
                <AuthModal
                    onClose={() => {
                        gate.setShowAuthModal(false);
                    }}
                    sessionId={sessionId}
                    reason={gate.authReason}
                />
            )}
            {gate.hasAccountBlocked && <RegisteredUserModal />}
            {gate.showReviewsModal && (
                <Suspense fallback={null}>
                    <ReviewsModal
                        onClose={() => {
                            gate.setShowReviewsModal(false);
                        }}
                    />
                </Suspense>
            )}
        </>
    );
}

/** Where to sign up or in with the guest conversation carried along. */
export function withGuestSession(path: string, sessionId: string): string {
    return `${path}${sessionId ? `?guest_session=${encodeURIComponent(sessionId)}` : ''}`;
}
