<?php

declare(strict_types=1);

namespace Tests\Feature\Platform\Async;

use App\Contracts\Pricing\EstimatorContract;
use App\Jobs\Platform\RunApiEstimateJob;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Testing\Fakes\QueueFake;
use Tests\Support\FakeEstimator;

/** The estimator the test chooses, and the async job a request queued. */
trait AsyncHelpers
{
    protected ?FakeEstimator $estimator = null;

    protected ?QueueFake $queue = null;

    protected function estimator(string $answer = 'priced'): FakeEstimator
    {
        $this->estimator = new FakeEstimator($answer);
        $this->app->instance(EstimatorContract::class, $this->estimator);

        return $this->estimator;
    }

    /** What the estimator was asked, once estimator() set one. */
    protected function asked(): FakeEstimator
    {
        $this->assertInstanceOf(FakeEstimator::class, $this->estimator);

        return $this->estimator;
    }

    protected function fakeQueue(): QueueFake
    {
        $this->queue = Queue::fake();

        return $this->queue;
    }

    /** The one RunApiEstimateJob the faked queue holds. */
    protected function queuedEstimate(): RunApiEstimateJob
    {
        $this->assertInstanceOf(QueueFake::class, $this->queue);
        $jobs = $this->queue->pushed(RunApiEstimateJob::class);
        $this->assertCount(1, $jobs);
        $job = $jobs->first();
        $this->assertInstanceOf(RunApiEstimateJob::class, $job);

        return $job;
    }

    /** Runs the one RunApiEstimateJob the faked queue holds, as a worker would. */
    protected function runQueuedEstimate(): RunApiEstimateJob
    {
        $job = $this->queuedEstimate();
        app()->call($job->handle(...));

        return $job;
    }
}
