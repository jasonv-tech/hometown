<?php

declare(strict_types=1);

namespace App\Http\Requests\Web;

use App\Http\Requests\Concerns\NormalizesEmail;
use Illuminate\Foundation\Http\FormRequest;
use Override;

final class ContactFormRequest extends FormRequest
{
    use NormalizesEmail;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, string[]>
     */
    public function rules(): array
    {
        // Someone signed in writes as their account; the page does not ask who they are.
        $guest = $this->user() === null;

        return [
            'name' => [$guest ? 'required' : 'nullable', 'string', 'min:2', 'max:100'],
            'email' => [$guest ? 'required' : 'nullable', 'email:strict', 'max:100'],
            'subject' => ['required', 'string', 'min:3', 'max:200'],
            'message' => ['required', 'string', 'min:10', 'max:2000'],
        ];
    }

    #[Override]
    public function messages(): array
    {
        return [
            'email.email' => 'Please use a real email address so we can reply to you.',
            'message.min' => 'Please share a few more details about your request.',
        ];
    }
}
