<?php

declare(strict_types=1);

namespace Hometown\IntelligenceStub;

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
use Hometown\IntelligenceStub\Community\CommunityAssistant;
use Hometown\IntelligenceStub\Community\CommunityTaskRunner;
use Hometown\IntelligenceStub\Community\RemoteEstimator;
use Hometown\IntelligenceStub\Community\TaskRateDemoSeeder;
use Hometown\IntelligenceStub\Null\NullAiScript;
use Hometown\IntelligenceStub\Null\NullAiTasks;
use Hometown\IntelligenceStub\Null\NullCallCopilot;
use Hometown\IntelligenceStub\Null\NullChurnRisk;
use Hometown\IntelligenceStub\Null\NullConversationAssistant;
use Hometown\IntelligenceStub\Null\NullDescribedJobPricing;
use Hometown\IntelligenceStub\Null\NullHealthScore;
use Hometown\IntelligenceStub\Null\NullIntentExtractor;
use Hometown\IntelligenceStub\Null\NullLlmClient;
use Hometown\IntelligenceStub\Null\NullProviderSearch;
use Hometown\IntelligenceStub\Null\NullPublicChat;
use Hometown\IntelligenceStub\Null\NullRanking;
use Hometown\IntelligenceStub\Null\OffEstimator;
use Illuminate\Support\ServiceProvider;
use Override;

/** Binds every intelligence contract to a null implementation, so the open edition runs without the package. */
final class StubServiceProvider extends ServiceProvider
{
    #[Override]
    public function register(): void
    {
        $this->app->bind(ProviderSearchServiceContract::class, NullProviderSearch::class);
        $assistant = (string) config('intelligence.assistant');
        $this->app->bind(ConversationAssistantContract::class, $assistant === 'community' ? CommunityAssistant::class : NullConversationAssistant::class);
        $this->app->bind(PublicChatContract::class, NullPublicChat::class);
        $this->app->bind(AiTaskContract::class, $assistant === 'community' ? CommunityTaskRunner::class : NullAiTasks::class);
        // The engine is the private package's; this edition prices through the Estimate API or not at all.
        $this->app->bind(EstimatorContract::class, config('intelligence.estimator') === 'remote' ? RemoteEstimator::class : OffEstimator::class);
        $this->app->bind(TaskRateSeedContract::class, TaskRateDemoSeeder::class);
        $this->app->bind(DescribedJobPricingContract::class, NullDescribedJobPricing::class);
        $this->app->bind(LlmClientContract::class, NullLlmClient::class);
        $this->app->bind(CallCopilotServiceContract::class, NullCallCopilot::class);
        $this->app->bind(AiScriptServiceContract::class, NullAiScript::class);
        $this->app->bind(AiIntentExtractorContract::class, NullIntentExtractor::class);
        $this->app->bind(AiRankingServiceContract::class, NullRanking::class);
        $this->app->bind(CustomerHealthScoreServiceContract::class, NullHealthScore::class);
        $this->app->bind(ChurnRiskServiceContract::class, NullChurnRisk::class);
    }
}
