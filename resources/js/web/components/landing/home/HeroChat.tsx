import type { ReactElement } from 'react';
import { ImagePlus, Send, X } from 'lucide-react';
import ChatInput from '@/components/chat/ChatInput';
import ChatMessageList from '@/components/chat/ChatMessageList';
import type { ImageHint } from '@/components/chat/useImageHint';
import { REVIEW_SUMMARY } from '@/data/reviewsData';
import ImageHintPopup from '@/web/components/ImageHintPopup';
import { withGuestSession, type GuestChatGate } from '../guest-chat/useGuestChatGate';

function TrustBanner({ onClick }: { onClick: () => void }): ReactElement {
    return (
        <div className="sticky top-20 z-20 px-2">
            <button
                type="button"
                onClick={onClick}
                className="mx-auto flex w-full max-w-3xl items-center justify-center gap-2 rounded-xl border border-border bg-card px-3 py-2 text-foreground shadow-sm transition-all hover:bg-muted sm:gap-3 sm:py-2.5"
            >
                <span className="flex items-center gap-1.5 text-xs font-semibold">
                    <span className="inline-flex h-4 w-4 items-center justify-center rounded-full bg-success text-xs text-white sm:h-5 sm:w-5">
                        &#10003;
                    </span>
                    Pros verified by our team
                </span>
                <span className="hidden text-xs text-muted-foreground sm:inline">&middot;</span>
                <span className="flex items-center gap-1 text-xs text-muted-foreground">
                    <span className="text-warning">&#9733;</span> {REVIEW_SUMMARY.rating.toFixed(1)} on Google
                </span>
                <span className="ml-auto text-xs font-semibold text-foreground group-hover:underline">
                    See Reviews &rarr;
                </span>
            </button>
        </div>
    );
}

/**
 * Above the input, not instead of it: replacing the composer left a visitor who had just been asked for their ZIP
 * with nowhere to type it. It carries the guest session, so the quote and the conversation survive registration.
 */
function SaveConversationBanner({ sessionId }: { sessionId: string }): ReactElement {
    return (
        <div className="mx-auto max-w-3xl rounded-2xl border border-foreground/25 bg-background p-4 text-center shadow-sm">
            <p className="text-sm font-semibold text-foreground">Keep this conversation</p>
            <p className="mt-1 text-xs text-muted-foreground">
                Create a free account to keep this conversation and finish booking.
            </p>
            <a
                href={withGuestSession('/register', sessionId)}
                className="mt-3 inline-flex w-full items-center justify-center rounded-xl bg-primary px-4 py-3 text-sm font-semibold text-primary-foreground transition-colors hover:bg-[#D3AA2C]"
            >
                Create free account
            </a>
            <a
                href={withGuestSession('/login', sessionId)}
                className="mt-2 inline-block text-xs font-medium text-muted-foreground underline underline-offset-2 hover:text-foreground"
            >
                I already have an account
            </a>
        </div>
    );
}

/** The conversation once it starts: pinned to the viewport, the sign-up gate with the input. */
export function ActiveChat({ gate }: { gate: GuestChatGate }): ReactElement {
    const { chat, imageUpload, isDisabled } = gate;
    const { messagesContainerRef, messagesEndRef } = chat;
    const showReviews = (): void => {
        gate.setShowReviewsModal(true);
    };
    return (
        <>
            <TrustBanner onClick={showReviews} />
            {/* min-h-0 so this flex child may be shorter than its content; without it the scroller is decorative. */}
            <div ref={messagesContainerRef} className="min-h-0 flex-1 overflow-y-auto py-4">
                <ChatMessageList
                    messages={chat.messages}
                    isAITyping={chat.isAITyping}
                    mode="guest"
                    messagesEndRef={messagesEndRef}
                    onHometownClick={showReviews}
                />
            </div>
            {/* The sign-up gate lives here, with the input. More in docs/internal/audit/PublicChatPage.tsx.md. */}
            <div
                className={`shrink-0 rounded-t-2xl border-t border-border bg-card p-3 ${imageUpload.isDragging ? 'ring-2 ring-ring' : ''}`}
                {...imageUpload.dragHandlers}
            >
                {chat.showSavePrompt && !gate.showAuthModal && (
                    <div className="mb-2">
                        <SaveConversationBanner sessionId={chat.sessionId} />
                    </div>
                )}
                <ChatInput
                    value={chat.inputMessage}
                    onChange={chat.setInputMessage}
                    onSend={gate.handleSend}
                    onKeyPress={gate.handleKeyPress}
                    isLoading={chat.isLoading}
                    disabled={isDisabled}
                    // Short on purpose: a longer one wrapped to two lines in this one-row box on a 393px phone.
                    placeholder={isDisabled ? 'Sign up to continue' : 'Type your message'}
                    selectedImages={imageUpload.selectedImages}
                    onImageSelect={(files) => void imageUpload.handleImageSelect(files)}
                    onRemoveImage={imageUpload.removeImage}
                    canAddMoreImages={imageUpload.canAddMore && !gate.imageLimitReached}
                    uploadError={imageUpload.uploadError}
                    simple
                    dataSeoSend
                />
            </div>
        </>
    );
}

function PickedPhotos({ gate }: { gate: GuestChatGate }): ReactElement {
    const { imageUpload } = gate;
    return (
        <>
            {imageUpload.isDragging && (
                <div className="flex items-center justify-center py-4">
                    <ImagePlus className="mr-2 h-6 w-6 text-foreground" />
                    <p className="text-sm font-semibold text-foreground">Drop images here</p>
                </div>
            )}
            {imageUpload.selectedImages.length > 0 && (
                <div className="mb-3 flex gap-2 overflow-x-auto pb-1">
                    {imageUpload.selectedImages.map((img, idx) => (
                        <div key={`${img.name}-${String(img.lastModified)}`} className="relative flex-shrink-0">
                            <img
                                src={URL.createObjectURL(img)}
                                alt={`Preview ${String(idx + 1)}`}
                                className="h-14 w-14 rounded-lg object-cover"
                            />
                            <button
                                type="button"
                                onClick={() => {
                                    imageUpload.removeImage(idx);
                                }}
                                aria-label={`Remove image ${String(idx + 1)}`}
                                className="absolute -top-1.5 -right-1.5 rounded-full bg-destructive p-0.5 text-destructive-foreground transition-[filter] hover:brightness-110"
                            >
                                <X className="h-3 w-3" />
                            </button>
                        </div>
                    ))}
                </div>
            )}
            {gate.imageLimitReached && (
                <div className="mb-3 rounded-xl border border-border bg-muted px-4 py-2 text-center text-xs text-warning-ink">
                    5-image limit reached.{' '}
                    <a href="/register" className="font-semibold underline">
                        Create a free account
                    </a>{' '}
                    for unlimited uploads.
                </div>
            )}
        </>
    );
}

function SendButton({ gate }: { gate: GuestChatGate }): ReactElement {
    const { chat, imageUpload } = gate;
    const empty = !chat.inputMessage.trim() && imageUpload.selectedImages.length === 0;
    return (
        <button
            type="button"
            data-seo-send
            onClick={gate.handleSend}
            disabled={empty || chat.isLoading || gate.isDisabled}
            aria-label="Send message"
            className="flex h-10 w-10 flex-shrink-0 items-center justify-center rounded-full bg-primary text-primary-foreground shadow-[inset_0_1px_0_rgb(255_255_255/0.2),0_6px_16px_-6px_var(--primary)] transition-transform duration-300 disabled:cursor-not-allowed disabled:opacity-40 disabled:shadow-none sm:h-12 sm:w-12"
        >
            {chat.isLoading ? (
                <div
                    className="h-4 w-4 animate-spin rounded-full border-2 border-primary-foreground border-t-transparent"
                    aria-hidden="true"
                />
            ) : (
                <Send className="h-4 w-4" aria-hidden="true" />
            )}
        </button>
    );
}

/** The hero's round box before the conversation starts: a photo, a line about the job, send. */
export function WelcomeComposer({
    gate,
    hint,
    showHint,
}: {
    gate: GuestChatGate;
    hint: ImageHint;
    showHint: boolean;
}): ReactElement {
    const { chat, imageUpload, isDisabled } = gate;
    const { fileInputRef } = imageUpload;
    return (
        <div
            className={`relative w-full ${imageUpload.isDragging ? 'rounded-2xl border-2 border-dashed border-primary bg-muted p-4' : ''}`}
            {...imageUpload.dragHandlers}
        >
            <PickedPhotos gate={gate} />
            <div
                className={`flex h-14 items-center gap-2 rounded-full border border-border/80 bg-card pr-2 pl-2 shadow-[var(--surface-highlight),var(--shadow-pop)] transition-[border-color,box-shadow] duration-300 focus-within:border-foreground/25 focus-within:shadow-[0_0_0_5px_color-mix(in_oklch,var(--primary)_13%,transparent),var(--shadow-pop)] sm:h-16 sm:gap-2.5 sm:pr-3 sm:pl-3 ${isDisabled ? 'opacity-60' : ''}`}
            >
                <input
                    ref={fileInputRef}
                    type="file"
                    multiple
                    accept="image/jpeg,image/png,image/gif,image/webp"
                    onChange={(e) => void imageUpload.handleImageSelect(e)}
                    className="hidden"
                />
                <div className="relative flex-shrink-0">
                    <ImageHintPopup
                        show={hint.showImageHint && showHint}
                        onDismiss={hint.dismissImageHint}
                        closingHint={hint.closingHint}
                    />
                    <button
                        type="button"
                        onClick={imageUpload.openFilePicker}
                        disabled={!imageUpload.canAddMore || gate.imageLimitReached || isDisabled}
                        className="flex h-10 w-10 items-center justify-center rounded-full text-muted-foreground transition-colors hover:bg-muted hover:text-foreground disabled:cursor-not-allowed disabled:opacity-50 sm:h-11 sm:w-11"
                        title="Attach image"
                        aria-label="Attach image"
                    >
                        <ImagePlus className="h-5 w-5" aria-hidden="true" />
                    </button>
                </div>
                <input
                    type="text"
                    value={chat.inputMessage}
                    onChange={(e) => {
                        chat.setInputMessage(e.target.value);
                    }}
                    onKeyDown={gate.handleKeyPress}
                    placeholder={isDisabled ? 'Sign up to continue' : '39531, I need 3 ceiling fans replaced'}
                    disabled={isDisabled}
                    aria-label="Chat message"
                    className="min-w-0 flex-1 border-0 bg-transparent px-1 text-sm text-foreground outline-none placeholder:text-muted-foreground disabled:cursor-not-allowed sm:px-2 sm:text-base md:text-lg"
                />
                <SendButton gate={gate} />
            </div>
        </div>
    );
}
