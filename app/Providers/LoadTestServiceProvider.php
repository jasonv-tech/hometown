<?php

declare(strict_types=1);

namespace App\Providers;

use App\Contracts\Pricing\EstimatorContract;
use App\Services\Platform\LoadTestEstimator;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\ServiceProvider;
use Override;

/** PLATFORM_STUB_MODEL swaps the estimator for LoadTestEstimator, decided when it is resolved; production ignores it and says so. */
final class LoadTestServiceProvider extends ServiceProvider
{
    #[Override]
    public function register(): void
    {
        $this->app->extend(EstimatorContract::class, static function (EstimatorContract $estimator, Application $app): EstimatorContract {
            if (! (bool) config('platform.stub_model')) {
                return $estimator;
            }

            if ($app->isProduction()) {
                Log::alert('PLATFORM_STUB_MODEL is set in production and ignored; estimates use the model.');

                return $estimator;
            }

            return new LoadTestEstimator;
        });
    }
}
