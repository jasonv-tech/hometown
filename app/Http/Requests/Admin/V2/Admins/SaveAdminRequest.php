<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\V2\Admins;

use App\Http\Requests\Admin\V2\AdminRequest;
use App\Http\Requests\Concerns\NormalizesEmail;
use App\Models\User;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\In;
use Illuminate\Validation\Rules\Unique;
use Illuminate\Validation\Validator;
use Override;

class SaveAdminRequest extends AdminRequest
{
    use NormalizesEmail;

    /**
     * @return array<string, Unique[]|string[]|In[]>
     */
    #[Override]
    public function rules(): array
    {
        $admin = $this->route('admin');
        $userId = $admin instanceof User ? $admin->id : null;

        $roles = ['admin', 'support', 'listings_manager', 'appointments_manager'];
        if ($this->user()?->isSuperAdmin() === true) {
            $roles[] = 'super_admin';
        }

        return [
            'first_name' => ['required', 'string', 'max:120'],
            'last_name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email:strict', Rule::unique('users', 'email')->ignore($userId)],
            'phone' => ['nullable', 'string', 'max:20'],
            'role' => ['required', Rule::in($roles)],
            'is_active' => ['nullable', 'boolean'],
            'password' => [$this->isMethod('post') ? 'required' : 'nullable', 'string', 'min:8'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $target = $this->route('admin');
            if (! $target instanceof User) {
                return;
            }

            $actor = $this->user();

            if ($actor !== null && $target->id === $actor->id
                && $this->input('role') !== $target->role) {
                $validator->errors()->add('role', "You can't change your own role.");
            }

            if ($actor !== null && ! $actor->isSuperAdmin() && $target->isSuperAdmin()) {
                $validator->errors()->add('role', 'Only a super admin can modify a super admin.');
            }
        });
    }
}
