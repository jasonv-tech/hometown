<?php

declare(strict_types=1);

namespace App\Actions\Crm;

use App\Enums\CustomerLifecycleStage;
use App\Events\Crm\CustomerCreated;
use App\Models\Customer;
use App\Support\Typed;

final readonly class CreateCustomerAction
{
    public function __construct(
        private TouchCustomerContactAction $touchCustomerContactAction,
        private RecordActivityAction $recordActivityAction,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(int $companyId, array $data): Customer
    {
        $data['company_id'] = $companyId;
        $data['lifecycle_stage'] ??= CustomerLifecycleStage::Lead->value;

        // Reuse existing customer with the same account, email or phone for this company
        // (including soft-deleted, since the unique indexes still apply).
        $findExisting = static function (string $column, mixed $value) use ($companyId): ?Customer {
            $value = Typed::filled($value);

            return $value === null || $value === '0' ? null : Customer::withTrashed()->where('company_id', $companyId)->where($column, $value)->first();
        };

        $existing = $findExisting('user_id', $data['user_id'] ?? null)
            ?? $findExisting('email', $data['email'] ?? null)
            ?? $findExisting('phone_e164', $data['phone_e164'] ?? null);

        if ($existing instanceof Customer) {
            if ($existing->trashed()) {
                $existing->restore();
            }

            $this->touchCustomerContactAction->execute($existing);

            return $existing;
        }

        $customer = new Customer;
        $customer->fill($data)->save();

        $this->recordActivityAction->execute(
            kind: 'customer.created',
            subject: $customer,
            companyId: $companyId,
            actorUserId: Typed::id($data['created_by_user_id'] ?? null),
            actorType: 'user',
            // Someone who only texted has no name yet: the email or phone stands in.
            summary: 'Customer '.(Typed::filled($customer->full_name) ?? Typed::filled($customer->email) ?? Typed::filled($customer->phone_e164) ?? 'without a name').' added',
        );

        event(new CustomerCreated($customer));

        return $customer;
    }
}
