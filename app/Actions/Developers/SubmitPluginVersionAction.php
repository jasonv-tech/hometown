<?php

declare(strict_types=1);

namespace App\Actions\Developers;

use App\Domain\Platform\WebhookUrlRejected;
use App\Domain\Store\PluginManifestValidator;
use App\Enums\Developers\SubmissionStatus;
use App\Enums\Store\PluginStatus;
use App\Models\Developers\DeveloperAccount;
use App\Models\Developers\PluginSubmission;
use App\Models\Store\Plugin;
use App\Services\Platform\WebhookUrlValidator;
use App\Support\Typed;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * A developer sends a plugin version for review: the manifest is checked, its addresses are refused if they point
 * inside a network, and the team owes an answer within ten business days.
 */
final readonly class SubmitPluginVersionAction
{
    private const int SLA_BUSINESS_DAYS = 10;

    public function __construct(private WebhookUrlValidator $urls) {}

    /** @param array<string, mixed> $manifest */
    public function execute(DeveloperAccount $developer, array $manifest, ?Plugin $plugin = null): PluginSubmission
    {
        $errors = PluginManifestValidator::errors($manifest);
        foreach (array_filter([$manifest['install_url'] ?? null, data_get($manifest, 'webhooks.url')], is_string(...)) as $url) {
            try {
                $this->urls->check($url);
            } catch (WebhookUrlRejected $refused) {
                $errors[] = "{$url}: {$refused->getMessage()}";
            }
        }

        if ($errors !== []) {
            throw new InvalidArgumentException(implode(' ', $errors));
        }

        return DB::transaction(static function () use ($developer, $manifest, $plugin): PluginSubmission {
            $plugin ??= Plugin::query()->firstOrCreate(['slug' => Typed::string($manifest['handle'] ?? null)], [
                'activation_kind' => ($manifest['activation_kind'] ?? null), 'feature_keys' => ($manifest['feature_keys'] ?? null), 'manifest' => $manifest,
                'pricing_model' => data_get($manifest, 'pricing.model', 'free'), 'ai_feature_keys' => data_get($manifest, 'pricing.ai_feature_keys'), 'version' => ($manifest['version'] ?? null), 'status' => PluginStatus::Draft,
                'is_first_party' => false, 'developer_account_id' => $developer->id, 'category' => $manifest['category'] ?? null,
            ]);
            if ($plugin->developer_account_id !== $developer->id) {
                throw new InvalidArgumentException('Another developer owns this handle.');
            }

            return PluginSubmission::query()->updateOrCreate(['plugin_id' => $plugin->id, 'version' => Typed::string($manifest['version'] ?? null)], [
                'developer_account_id' => $developer->id, 'manifest' => $manifest, 'status' => SubmissionStatus::Submitted,
                'submitted_at' => now(), 'sla_due_at' => now()->addWeekdays(self::SLA_BUSINESS_DAYS),
            ]);
        });
    }
}
