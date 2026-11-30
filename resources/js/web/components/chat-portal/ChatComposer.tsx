import { useState, type ReactElement } from 'react';
import { Calendar, X } from 'lucide-react';
import DatePicker from 'react-datepicker';
import 'react-datepicker/dist/react-datepicker.css';
import ChatInput from '@/components/chat/ChatInput';
import type { PortalChat } from '@/hooks/chat/usePortalChat';
import type { UseImageUploadReturn } from '@/hooks/useImageUpload';
import type { ImageHint } from '@/components/chat/useImageHint';

export const MAX_IMAGES = 5;

function DateChooser({ onPick, onClose }: { onPick: (date: Date) => void; onClose: () => void }): ReactElement {
    const [selectedDate, setSelectedDate] = useState<Date | null>(null);
    const [today] = useState(() => new Date());
    return (
        <div className="mx-auto mt-4 max-w-4xl rounded-xl border border-border bg-card p-4 shadow-lg">
            <div className="mb-3 flex items-center justify-between">
                <h3 className="text-sm font-semibold text-foreground">Pick a date</h3>
                <button
                    type="button"
                    onClick={onClose}
                    className="text-muted-foreground hover:text-foreground"
                    aria-label="Close date picker"
                >
                    <X className="h-4 w-4" />
                </button>
            </div>
            <DatePicker
                selected={selectedDate}
                onChange={(date: Date | null) => {
                    if (!date) return;
                    setSelectedDate(date);
                    onPick(date);
                }}
                minDate={today}
                inline
                calendarClassName="bg-card"
            />
        </div>
    );
}

function DateButton({ onToggle }: { onToggle: () => void }): ReactElement {
    return (
        <button
            type="button"
            onClick={onToggle}
            className="flex-shrink-0 rounded-lg p-2 text-muted-foreground transition-all hover:bg-muted hover:text-foreground"
            aria-label="Pick a date"
        >
            <Calendar className="h-4 w-4 sm:h-5 sm:w-5" />
        </button>
    );
}

/** The photo props of the input: the selection when the thread takes photos, nothing otherwise. */
function photoProps(chat: PortalChat, imageUpload: UseImageUploadReturn, hint: ImageHint) {
    const allowed = chat.canUploadImages;
    return {
        selectedImages: allowed ? imageUpload.selectedImages : [],
        onImageSelect: allowed ? (files: File[]) => void imageUpload.handleImageSelect(files) : undefined,
        onRemoveImage: imageUpload.removeImage,
        canAddMoreImages: imageUpload.canAddMore,
        maxImages: MAX_IMAGES,
        isUploading: chat.isUploading,
        uploadProgress: chat.uploadProgress,
        uploadError: imageUpload.uploadError,
        showImageButton: allowed,
        showImageHint: hint.showImageHint,
        onDismissImageHint: hint.dismissImageHint,
        closingHint: hint.closingHint,
    };
}

/** The message box, with photos when the thread takes them and a date picker when it is the assistant's. */
export default function ChatComposer({
    chat,
    imageUpload,
    hint,
    placeholder,
}: {
    chat: PortalChat;
    imageUpload: UseImageUploadReturn;
    hint: ImageHint;
    placeholder: string;
}): ReactElement {
    const [showDatePicker, setShowDatePicker] = useState(false);
    const send = (): void => {
        const images = [...imageUpload.selectedImages];
        imageUpload.clearImages();
        void chat.sendMessage(null, images);
    };
    const askForDay = (date: Date): void => {
        const day = date.toLocaleDateString('en-US', {
            weekday: 'long',
            month: 'long',
            day: 'numeric',
            year: 'numeric',
        });
        chat.setInputMessage(`I'm looking for availability on ${day}`);
        setShowDatePicker(false);
    };
    const toggleDates = (): void => {
        setShowDatePicker(!showDatePicker);
    };

    return (
        <div className="flex-shrink-0 border-t border-border bg-muted p-4 sm:p-6">
            <ChatInput
                value={chat.inputMessage}
                onChange={(val) => {
                    chat.setInputMessage(val);
                    if (val.trim().length > 0) chat.setHasInputInteraction(true);
                }}
                onSend={send}
                onKeyPress={(e) => {
                    if (e.key === 'Enter' && !e.shiftKey) {
                        e.preventDefault();
                        send();
                    }
                }}
                isLoading={chat.isLoading}
                placeholder={placeholder}
                {...photoProps(chat, imageUpload, hint)}
                enableAutocomplete={chat.messages.length === 0}
                userData={chat.userData}
                onInputFocus={() => {
                    chat.setHasInputInteraction(true);
                }}
                appendButton={chat.currentChat?.is_ai_chat !== false ? <DateButton onToggle={toggleDates} /> : null}
            />
            {showDatePicker && (
                <DateChooser
                    onPick={askForDay}
                    onClose={() => {
                        setShowDatePicker(false);
                    }}
                />
            )}
        </div>
    );
}
