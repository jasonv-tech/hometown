<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\Crm;

use App\Http\Requests\Concerns\NormalizesEmail;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Override;

/**
 * The customer approving a quote on /q/{token}: their name and the signature
 * drawn or typed on the page, which arrives as a PNG data URI.
 */
class ApproveQuoteRequest extends FormRequest
{
    use NormalizesEmail;

    /** A signature drawn on a phone is 20 to 60 KB; 500,000 base64 characters is about 375 KB. */
    private const int MAX_SIGNATURE_LENGTH = 500_000;

    private const string NO_SIGNATURE = 'Add your signature before you approve.';

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<string|Closure(string, mixed, Closure(string): mixed): void>> who signs, and a
     *                                                                                          signature drawn as a PNG
     */
    public function rules(): array
    {
        return [
            'signed_by_name' => ['required', 'string', 'max:200'],
            'signed_by_email' => ['nullable', 'email:strict', 'max:255'],
            'signature_image' => ['bail', 'required', 'string', 'max:'.self::MAX_SIGNATURE_LENGTH, /** @phpcsSuppress SlevomatCodingStandard.Functions.UnusedParameter */ function (string $attribute, mixed $value, Closure $fail): void {
                if (! is_string($value) || ! $this->isPng($value)) {
                    $fail(self::NO_SIGNATURE);
                }
            }],
        ];
    }

    #[Override]
    public function messages(): array
    {
        return [
            'signed_by_name.required' => 'Enter your full name.',
            'signature_image.required' => self::NO_SIGNATURE,
            'signature_image.string' => self::NO_SIGNATURE,
            'signature_image.max' => 'That signature is too large. Clear it and sign again.',
        ];
    }

    /**
     * @return array<int, string>
     */
    protected function emailFields(): array
    {
        return ['signed_by_email'];
    }

    private function isPng(string $dataUri): bool
    {
        if (preg_match('#^data:image/png;base64,([A-Za-z0-9+/]+={0,2})$#', $dataUri, $m) !== 1) {
            return false;
        }

        return str_starts_with((string) base64_decode($m[1], true), "\x89PNG\r\n\x1a\n");
    }
}
