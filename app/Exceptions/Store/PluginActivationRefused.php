<?php

declare(strict_types=1);

namespace App\Exceptions\Store;

use App\Enums\Store\PluginPricingModel;
use App\Models\Store\Plugin;
use RuntimeException;

/** A plugin that needs a right the pro does not hold, with where to buy it. */
final class PluginActivationRefused extends RuntimeException
{
    /** @param array{web_url: string, apple_sku: string|null, google_sku: string|null} $checkout */
    public function __construct(public readonly array $checkout, string $message = 'This add-on needs a subscription.')
    {
        parent::__construct($message);
    }

    public static function needsRight(Plugin $plugin): self
    {
        return new self(
            ['web_url' => '/portal/contractor/store/'.$plugin->slug, 'apple_sku' => $plugin->apple_sku, 'google_sku' => $plugin->google_sku],
            $plugin->pricing_model === PluginPricingModel::OneTime ? 'This add-on is bought once before it turns on.' : 'This add-on needs a subscription.',
        );
    }

    /** A feature of a plan: the way in is the plan, so the link goes to the plans. */
    public static function partOfPlan(): self
    {
        return new self(['web_url' => '/pricing', 'apple_sku' => null, 'google_sku' => null]);
    }
}
