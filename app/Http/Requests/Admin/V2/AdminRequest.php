<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\V2;

use Illuminate\Foundation\Http\FormRequest;

/** A form the admin panel sends: only an admin may, whatever the route already checked. */
abstract class AdminRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    /** @return array<string, array<mixed>> */
    abstract public function rules(): array;
}
