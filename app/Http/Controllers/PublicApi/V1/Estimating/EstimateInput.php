<?php

declare(strict_types=1);

namespace App\Http\Controllers\PublicApi\V1\Estimating;

use App\Exceptions\PublicApi\Problem;
use App\Http\Controllers\PublicApi\V1\Concerns\StrictParams;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Validator as ValidatorInstance;

/** The body of POST /v1/estimates and of a follow-up: what may be sent, checked, and read back with types. */
final class EstimateInput
{
    use StrictParams;

    private const array TOP_LEVEL = ['input', 'region', 'currency', 'locale', 'hourly_rate', 'crew_size', 'include_extras', 'mode', 'end_user_id', 'customer_id', 'metadata'];

    private const array INPUT = ['text', 'messages', 'images'];

    /** @return array<string, mixed> */
    public function validated(Request $request, bool $followUp): array
    {
        $this->onlyParams($request, self::TOP_LEVEL, 'body');
        foreach (array_keys((array) $request->input('input', [])) as $name) {
            if (! in_array($name, self::INPUT, true)) {
                throw Problem::make('invalid_request', "input.{$name} is not a parameter of this request.", "input.{$name}");
            }
        }

        $validator = Validator::make($request->all(), $this->rules($followUp), [
            'mode.in' => 'mode is sync or async.',
            'input.text.required_without_all' => 'Send input.text, input.messages or input.images.',
        ]);
        $validator->after(static function (ValidatorInstance $v) use ($request): void {
            foreach (array_keys((array) $request->input('metadata', [])) as $name) {
                if (mb_strlen((string) $name) > 40) {
                    $v->errors()->add('metadata', 'Metadata keys are at most 40 characters.');
                }
            }
        });

        /** @var array<string, mixed> */
        return $validator->validate();
    }

    /**
     * What the customer said: the text and the conversation before it.
     *
     * @param  array<string, mixed>  $data
     * @return array{0: string|null, 1: list<array{role: string, content: string}>}
     */
    public function said(array $data): array
    {
        $input = (array) ($data['input'] ?? []);
        $messages = [];
        foreach ((array) ($input['messages'] ?? []) as $message) {
            if (is_array($message) && is_string($message['role'] ?? null) && is_string($message['content'] ?? null)) {
                $messages[] = ['role' => $message['role'], 'content' => $message['content']];
            }
        }

        return [is_string($input['text'] ?? null) ? $input['text'] : null, $messages];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return list<array{data?: string, mime?: string}>
     */
    public function images(array $data): array
    {
        $images = [];
        foreach ((array) (((array) ($data['input'] ?? []))['images'] ?? []) as $image) {
            if (is_array($image)) {
                $images[] = array_filter(['data' => is_string($image['data'] ?? null) ? $image['data'] : null, 'mime' => is_string($image['mime'] ?? null) ? $image['mime'] : null], is_string(...));
            }
        }

        return $images;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{crew_size?: int|null, include_extras?: bool|null, hourly_rate?: float|int|string|null}
     */
    public function options(array $data): array
    {
        $options = [];
        if (isset($data['crew_size']) && is_numeric($data['crew_size'])) {
            $options['crew_size'] = (int) $data['crew_size'];
        }

        if (isset($data['include_extras'])) {
            $options['include_extras'] = (bool) $data['include_extras'];
        }

        if (isset($data['hourly_rate']) && is_numeric($data['hourly_rate'])) {
            $options['hourly_rate'] = (float) $data['hourly_rate'];
        }

        return $options;
    }

    /** @return array<string, list<string>> */
    private function rules(bool $followUp): array
    {
        return [
            'input' => ['required', 'array'],
            'input.text' => [$followUp ? 'prohibited' : 'required_without_all:input.messages,input.images', 'nullable', 'string', 'max:4000'],
            'input.messages' => [$followUp ? 'required' : 'nullable', 'array', 'max:10'],
            'input.messages.*.role' => ['required', 'in:customer,assistant'],
            'input.messages.*.content' => ['required', 'string', 'max:1000'],
            'input.images' => [$followUp ? 'prohibited' : 'nullable', 'array', 'max:'.config('platform.images.max')],
            // Photos come as JSON base64; a multipart file is not one of them.
            'input.images.*' => ['array'],
            'input.images.*.data' => ['required', 'string'],
            'input.images.*.mime' => ['nullable', 'string', 'max:40'],
            'region' => ['nullable', 'string', 'exists:pricing_regions,code'],
            'currency' => ['nullable', 'string', 'size:3'],
            'locale' => ['nullable', 'string', 'max:10', 'regex:/^[a-z]{2}(-[A-Z]{2})?$/'],
            'hourly_rate' => ['nullable', 'numeric', 'min:1', 'max:2000'],
            'crew_size' => ['nullable', 'integer', 'min:1', 'max:10'],
            'include_extras' => ['nullable', 'boolean'],
            'mode' => ['nullable', 'in:sync,async'],
            'end_user_id' => ['nullable', 'string', 'max:64'],
            'customer_id' => ['nullable', 'string', 'max:40'],
            'metadata' => ['nullable', 'array', 'max:20'],
            'metadata.*' => ['nullable', 'string', 'max:500'],
        ];
    }
}
