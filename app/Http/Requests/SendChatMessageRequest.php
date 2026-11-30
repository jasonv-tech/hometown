<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\ChatAttachment;
use Illuminate\Foundation\Http\FormRequest;
use Override;

class SendChatMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Authorization handled in controller
        return true;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        $maxFiles = ChatAttachment::maxFilesPerMessage();
        // KB for validation
        $maxSize = ChatAttachment::maxFileSize() / 1024;

        return [
            'message' => ['required_without:images', 'nullable', 'string', 'max:5000'],
            'images' => ['nullable', 'array', "max:{$maxFiles}"],
            'images.*' => [
                'file',
                'image',
                'mimes:jpeg,jpg,png,gif,webp',
                "max:{$maxSize}",
            ],
            'is_ai_response' => ['sometimes', 'boolean'],
            // A private line to the assistant. Never relayed to the customer,
            // never shown to them, and it does not count as taking over the
            // conversation the way a normal contractor reply does.
            'internal' => ['sometimes', 'boolean'],
            'language' => ['nullable', 'string', 'in:es,en,fr,de'],
        ];
    }

    #[Override]
    public function messages(): array
    {
        return [
            'message.required_without' => 'You must provide a message or at least one image.',
            'images.max' => 'Maximum '.ChatAttachment::maxFilesPerMessage().' images per message.',
            'images.*.max' => 'Each image must be less than 10MB.',
            'images.*.mimes' => 'Only JPG, PNG, GIF and WebP images are allowed.',
            'images.*.image' => 'The file must be a valid image.',
        ];
    }

    #[Override]
    protected function prepareForValidation(): void
    {
        // Allow empty message if there are images
        if ($this->hasFile('images') && ! $this->has('message')) {
            $this->merge(['message' => null]);
        }
    }
}
