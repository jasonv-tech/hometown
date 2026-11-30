import { useRef, useState, type KeyboardEvent, type ReactElement, type ReactNode } from 'react';
import { Send, ImagePlus } from 'lucide-react';
import type { CustomerPlace } from '@/data/homeServices';
import ImageHintPopup from '@/web/components/ImageHintPopup';
import ChatAutocomplete from './ChatAutocomplete';
import ImageAttachButton from './ImageAttachButton';
import ImagePreviewBar from './ImagePreviewBar';

export interface ChatInputProps {
    value: string;
    onChange: (value: string) => void;
    onSend: () => void;
    onKeyPress: (e: KeyboardEvent) => void;
    isLoading: boolean;
    disabled?: boolean;
    placeholder?: string;

    // Photos
    selectedImages?: File[];
    onImageSelect?: ((files: File[]) => void) | undefined;
    onRemoveImage?: (index: number) => void;
    canAddMoreImages?: boolean;
    maxImages?: number;
    isUploading?: boolean;
    uploadProgress?: number;
    uploadError?: string;
    showImageButton?: boolean;

    // The "send a photo" nudge
    showImageHint?: boolean;
    onDismissImageHint?: () => void;
    closingHint?: boolean;

    // Suggestions while the first message is typed
    enableAutocomplete?: boolean;
    userData?: CustomerPlace | null;
    onInputFocus?: () => void;

    /** An extra button beside the box, as the portal's date picker. */
    appendButton?: ReactNode;

    /** A plain box without suggestions, for the guest chat. */
    simple?: boolean;

    /** Marks the send button for the SEO page's first-touch send. */
    dataSeoSend?: boolean;
}

function Hint({ props }: { props: ChatInputProps }): ReactElement {
    return (
        <ImageHintPopup
            show={props.showImageHint ?? false}
            onDismiss={props.onDismissImageHint ?? (() => undefined)}
            closingHint={props.closingHint ?? false}
        />
    );
}

function CompactAttach({ onSelect, disabled }: { onSelect: (files: File[]) => void; disabled: boolean }): ReactElement {
    const fileInputRef = useRef<HTMLInputElement>(null);
    return (
        <>
            <button
                type="button"
                onClick={() => fileInputRef.current?.click()}
                disabled={disabled}
                className="flex h-10 w-10 items-center justify-center rounded-full text-muted-foreground transition-colors hover:bg-muted hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:ring-offset-card focus-visible:outline-none disabled:cursor-not-allowed disabled:opacity-50"
                title="Attach image"
                aria-label="Attach image"
            >
                <ImagePlus className="h-5 w-5" aria-hidden="true" />
            </button>
            <input
                ref={fileInputRef}
                type="file"
                multiple
                accept="image/jpeg,image/png,image/gif,image/webp"
                onChange={(e) => {
                    const files = Array.from(e.target.files ?? []);
                    if (files.length > 0) onSelect(files);
                    e.target.value = '';
                }}
                className="hidden"
            />
        </>
    );
}

/** The photo button with its nudge, when the thread takes photos. */
function PhotoButton({ props, compact }: { props: ChatInputProps; compact: boolean }): ReactElement | null {
    const { onImageSelect } = props;
    if (props.showImageButton === false || !onImageSelect) return null;
    const full = props.canAddMoreImages === false;
    return (
        <div className="relative flex-shrink-0">
            <Hint props={props} />
            {compact ? (
                <CompactAttach onSelect={onImageSelect} disabled={full || Boolean(props.disabled)} />
            ) : (
                <ImageAttachButton
                    onSelect={onImageSelect}
                    disabled={props.isLoading || full}
                    maxFiles={(props.maxImages ?? 5) - (props.selectedImages ?? []).length}
                />
            )}
        </div>
    );
}

function canSend(props: ChatInputProps): boolean {
    const hasContent = props.value.trim().length > 0 || (props.selectedImages ?? []).length > 0;
    return hasContent && !props.isLoading && !props.disabled;
}

/** The guest chat's round box: photo, text, send. */
function SimpleBox({ props }: { props: ChatInputProps }): ReactElement {
    const [isFocused, setIsFocused] = useState(false);
    const disabled = props.disabled ?? false;
    return (
        <div
            className={`flex items-end gap-2 rounded-3xl border border-border bg-card p-2 shadow-sm transition-all focus-within:border-foreground/30 focus-within:shadow-md ${disabled ? 'opacity-60' : ''}`}
        >
            <PhotoButton props={props} compact />
            {/* One line is 40px, as tall as the buttons beside it, so they sit level with the text. */}
            <textarea
                value={props.value}
                onChange={(e) => {
                    props.onChange(e.target.value);
                }}
                onKeyDown={props.onKeyPress}
                onFocus={() => {
                    setIsFocused(true);
                    props.onInputFocus?.();
                }}
                onBlur={() => {
                    setIsFocused(false);
                }}
                placeholder={isFocused ? '' : (props.placeholder ?? 'Type your message…')}
                rows={1}
                disabled={disabled}
                aria-label="Chat message"
                className="flex-1 resize-none border-0 bg-transparent px-2 py-2 text-base leading-6 text-foreground outline-none placeholder:text-muted-foreground disabled:cursor-not-allowed sm:py-1.5 sm:text-lg sm:leading-7"
                style={{ maxHeight: '160px' }}
            />
            <button
                type="button"
                data-seo-send={props.dataSeoSend ? '' : undefined}
                onClick={props.onSend}
                disabled={!canSend(props)}
                aria-label="Send message"
                className="flex h-10 w-10 flex-shrink-0 items-center justify-center rounded-full bg-primary text-primary-foreground transition-transform focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:ring-offset-card focus-visible:outline-none disabled:cursor-not-allowed disabled:opacity-40"
            >
                {props.isLoading ? (
                    <div
                        className="h-4 w-4 animate-spin rounded-full border-2 border-primary-foreground border-t-transparent"
                        aria-hidden="true"
                    />
                ) : (
                    <Send className="h-4 w-4" aria-hidden="true" />
                )}
            </button>
        </div>
    );
}

/** The portal's box: suggestions on the first message, the photo button and any extra button inside. */
function FullBox({ props }: { props: ChatInputProps }): ReactElement {
    const { onChange, onInputFocus } = props;
    return (
        <div className="flex items-end space-x-2 md:space-x-4">
            <div className="flex-1 rounded-xl border border-border bg-card p-1.5 transition-colors focus-within:border-primary md:rounded-2xl md:p-2">
                <ChatAutocomplete
                    value={props.value}
                    onChange={(val: string) => {
                        onChange(val);
                        if (val.trim().length > 0) onInputFocus?.();
                    }}
                    onSubmit={props.onSend}
                    placeholder={props.placeholder ?? 'Type your message…'}
                    disabled={Boolean(props.disabled) || props.isLoading}
                    className="flex-1"
                    userData={props.userData ?? null}
                    enableAutocomplete={props.enableAutocomplete ?? false}
                    hidePlaceholderOnFocus
                    onInputFocus={onInputFocus}
                >
                    {{ prepend: <PhotoButton props={props} compact={false} />, append: props.appendButton ?? null }}
                </ChatAutocomplete>
            </div>
            <button
                type="button"
                aria-label="Send message"
                data-seo-send={props.dataSeoSend ? '' : undefined}
                onClick={props.onSend}
                disabled={!canSend(props)}
                className="flex items-center justify-center rounded-xl bg-primary px-4 py-2.5 text-primary-foreground transition-all hover:bg-[#D3AA2C] disabled:cursor-not-allowed disabled:opacity-50 md:rounded-2xl md:px-6 md:py-3"
            >
                {props.isLoading ? (
                    <div className="h-4 w-4 animate-spin rounded-full border-2 border-white border-t-transparent md:h-5 md:w-5" />
                ) : (
                    <Send className="h-4 w-4 md:h-5 md:w-5" />
                )}
            </button>
        </div>
    );
}

export default function ChatInput(props: ChatInputProps): ReactElement {
    const { selectedImages = [], onRemoveImage } = props;
    return (
        <div className="mx-auto max-w-4xl">
            {selectedImages.length > 0 && onRemoveImage && (
                <ImagePreviewBar
                    images={selectedImages}
                    onRemove={onRemoveImage}
                    uploading={props.isUploading ?? false}
                    progress={props.uploadProgress ?? 0}
                    maxImages={props.maxImages ?? 5}
                />
            )}
            {props.uploadError && <p className="mb-2 text-xs text-warning-ink">{props.uploadError}</p>}
            {props.simple ? <SimpleBox props={props} /> : <FullBox props={props} />}
            <p className="mt-2 text-center text-xs text-muted-foreground md:mt-3">
                Homie can make mistakes. Check the price and the time before you book.
            </p>
        </div>
    );
}
