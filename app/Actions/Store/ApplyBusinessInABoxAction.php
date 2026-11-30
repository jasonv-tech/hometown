<?php

declare(strict_types=1);

namespace App\Actions\Store;

use App\Models\Company;
use App\Models\PricingRegion;
use App\Models\ProviderAvailability;
use App\Models\Store\Plugin;
use App\Models\User;
use App\Support\Typed;
use Illuminate\Support\Facades\DB;

/**
 * A Business-in-a-Box: sets up a company for one kind of business from the plugin's default_config, its trades,
 * hourly rate, time zone, region, weekly hours and message templates. It fills only what is empty unless forced,
 * and the punch-list templates stay in the install's settings.
 */
final readonly class ApplyBusinessInABoxAction
{
    public function __construct(private SyncCompanyTradesAction $trades) {}

    /** @return array<string, mixed> the settings the install keeps */
    public function execute(User $user, Plugin $plugin, bool $force = false): array
    {
        $config = $plugin->default_config ?? [];
        $company = $user->company;
        if (! $company instanceof Company) {
            return [];
        }

        DB::transaction(function () use ($company, $config, $force): void {
            $this->profile($company, $config, $force);
            if ($force || $company->specialtySubtypes()->count() === 0) {
                $this->trades->execute($company, (array) ($config['trades'] ?? []));
            }

            $this->hours($company, (array) ($config['weekly_hours'] ?? []), $force);
            $this->templates($company, (array) ($config['sms_templates'] ?? []), 'sms_templates', $force);
            $this->templates($company, (array) ($config['email_templates'] ?? []), 'email_templates', $force);
        });

        return ['punch_list_templates' => array_values((array) ($config['punch_list_templates'] ?? [])), 'applied_at' => now()->toIso8601String()];
    }

    /** @param array<array-key, mixed> $config */
    private function profile(Company $company, array $config, bool $force): void
    {
        $region = is_string($config['region_code'] ?? null) ? PricingRegion::query()->where('code', $config['region_code'])->first() : null;
        $zone = is_string($config['timezone'] ?? null) ? $config['timezone'] : $region?->default_timezone;
        $changes = array_filter([
            'hourly_rate' => is_numeric($config['hourly_rate'] ?? null) ? (float) $config['hourly_rate'] : null,
            'region_code' => $region?->code,
            'timezone' => is_string($zone) ? $zone : null,
        ], static fn (mixed $value, string $column): bool => $value !== null && ($force || $company->getAttribute($column) === null), ARRAY_FILTER_USE_BOTH);
        if ($changes !== []) {
            $company->forceFill($changes)->save();
        }
    }

    /** @param array<array-key, mixed> $weekly {days: [1..7], start: "08:00", end: "17:00"} */
    private function hours(Company $company, array $weekly, bool $force): void
    {
        $days = array_values(array_filter((array) ($weekly['days'] ?? []), is_int(...)));
        if ($days === [] || ! is_string($weekly['start'] ?? null) || ! is_string($weekly['end'] ?? null)) {
            return;
        }

        $availability = ProviderAvailability::ensureGlobal($company->id);
        $empty = $availability->slots === [] || $availability->slots === null;
        if ($force || $empty) {
            $availability->forceFill(['slots' => [['start' => $weekly['start'], 'end' => $weekly['end']]], 'work_days' => $days, 'is_active' => true])->save();
        }
    }

    /** @param array<array-key, mixed> $templates each {key, name, locale, body, subject?} */
    private function templates(Company $company, array $templates, string $table, bool $force): void
    {
        foreach ($templates as $template) {
            if (! is_array($template) || ! is_string($template['key'] ?? null) || ! is_string($template['body'] ?? null)) {
                continue;
            }

            $this->upsertTemplate($company, $template, $table, $force);
        }
    }

    /**
     * One template, added or updated.
     *
     * @param  array<mixed>  $template  with a string key and body
     */
    private function upsertTemplate(Company $company, array $template, string $table, bool $force): void
    {
        $key = Typed::string($template['key'] ?? null);
        $body = Typed::string($template['body'] ?? null);
        $where = ['company_id' => $company->id, 'key' => $key, 'locale' => Typed::string($template['locale'] ?? 'en')];
        $values = $table === 'email_templates'
            ? ['name' => Typed::string($template['name'] ?? $key), 'subject_line' => $template['subject'] ?? null, 'body_markdown' => $body, 'updated_at' => now()]
            : ['name' => Typed::string($template['name'] ?? $key), 'body' => $body, 'updated_at' => now()];
        $exists = DB::table($table)->where($where)->exists();
        if (! $exists) {
            DB::table($table)->insert([...$where, ...$values, 'created_at' => now()]);
        } elseif ($force) {
            DB::table($table)->where($where)->update($values);
        }
    }
}
