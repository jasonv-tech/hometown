<?php

declare(strict_types=1);

namespace Tests\Community;

use App\Contracts\Ai\AiTaskContract;
use App\Contracts\Ai\ConversationAssistantContract;
use App\Contracts\Ai\PublicChatContract;
use App\Contracts\Pricing\DescribedJobPricingContract;
use App\Contracts\Pricing\EstimatorContract;
use App\Contracts\Pricing\TaskRateSeedContract;
use App\Contracts\Services\AiIntentExtractorContract;
use App\Contracts\Services\AiRankingServiceContract;
use App\Contracts\Services\AiScriptServiceContract;
use App\Contracts\Services\CallCopilotServiceContract;
use App\Contracts\Services\ChurnRiskServiceContract;
use App\Contracts\Services\CustomerHealthScoreServiceContract;
use App\Contracts\Services\LlmClientContract;
use App\Contracts\Services\ProviderSearchServiceContract;
use Tests\TestCase;

/** Every intelligence contract resolves, to the private package in the full edition or to the stub in the open one. */
final class StubBindingsTest extends TestCase
{
    private const array CONTRACTS = [
        AiTaskContract::class, ConversationAssistantContract::class, PublicChatContract::class,
        DescribedJobPricingContract::class, EstimatorContract::class, TaskRateSeedContract::class,
        AiIntentExtractorContract::class, AiRankingServiceContract::class, AiScriptServiceContract::class,
        CallCopilotServiceContract::class, ChurnRiskServiceContract::class,
        CustomerHealthScoreServiceContract::class, LlmClientContract::class, ProviderSearchServiceContract::class,
    ];

    public function test_every_contract_resolves_to_the_package_or_the_stub(): void
    {
        $outside = [];
        foreach (self::CONTRACTS as $contract) {
            $class = $this->app->make($contract)::class;
            if (! str_starts_with($class, 'Hometown\Intelligence\\') && ! str_starts_with($class, 'Hometown\IntelligenceStub\\')) {
                $outside[] = "{$contract} => {$class}";
            }
        }

        $this->assertSame([], $outside);
    }
}
