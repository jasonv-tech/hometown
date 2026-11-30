<?php

declare(strict_types=1);

namespace App\Http\Requests\Contractor;

use Illuminate\Foundation\Http\FormRequest;

/** A calculator quote: a task the rates know, how much of it, and optionally the crew. */
final class CalculatorQuoteRequest extends FormRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'task' => ['required', 'string', 'max:120'],
            'quantity' => ['required', 'numeric', 'min:0.01', 'max:100000'],
            'crew_size' => ['nullable', 'integer', 'min:1', 'max:20'],
        ];
    }
}
