<?php

// SPDX-FileCopyrightText: 2026 Hometown Workforce, LLC
// SPDX-License-Identifier: FSL-1.1-MIT
// Generated from the Hometown API contract 2026-10-05. Do not edit.

declare(strict_types=1);

namespace Hometown\Estimator\Resources;

use Hometown\Estimator\Http\Transport;

/** One property per resource. The client extends it. */
abstract class ResourceSet
{
    public readonly AccountResource $account;

    public readonly AppResource $app;

    public readonly AppointmentsResource $appointments;

    public readonly AvailabilityResource $availability;

    public readonly BalanceResource $balance;

    public readonly BillingResource $billing;

    public readonly BlockOffsResource $blockOffs;

    public readonly ConnectionsResource $connections;

    public readonly ContractorEstimatesResource $contractorEstimates;

    public readonly CustomersResource $customers;

    public readonly EstimatesResource $estimates;

    public readonly EventsResource $events;

    public readonly FeedResource $feed;

    public readonly InvoicesResource $invoices;

    public readonly JobsResource $jobs;

    public readonly MileageResource $mileage;

    public readonly PluginsResource $plugins;

    public readonly ProfileResource $profile;

    public readonly ReceiptsResource $receipts;

    public readonly RecordsResource $records;

    public readonly ReferralsResource $referrals;

    public readonly RegionsResource $regions;

    public readonly ReviewsResource $reviews;

    public readonly TasksResource $tasks;

    public readonly ThreadsResource $threads;

    public readonly UsageResource $usage;

    public readonly WebhookEndpointsResource $webhookEndpoints;

    public function __construct(Transport $transport)
    {
        $this->account = new AccountResource($transport);
        $this->app = new AppResource($transport);
        $this->appointments = new AppointmentsResource($transport);
        $this->availability = new AvailabilityResource($transport);
        $this->balance = new BalanceResource($transport);
        $this->billing = new BillingResource($transport);
        $this->blockOffs = new BlockOffsResource($transport);
        $this->connections = new ConnectionsResource($transport);
        $this->contractorEstimates = new ContractorEstimatesResource($transport);
        $this->customers = new CustomersResource($transport);
        $this->estimates = new EstimatesResource($transport);
        $this->events = new EventsResource($transport);
        $this->feed = new FeedResource($transport);
        $this->invoices = new InvoicesResource($transport);
        $this->jobs = new JobsResource($transport);
        $this->mileage = new MileageResource($transport);
        $this->plugins = new PluginsResource($transport);
        $this->profile = new ProfileResource($transport);
        $this->receipts = new ReceiptsResource($transport);
        $this->records = new RecordsResource($transport);
        $this->referrals = new ReferralsResource($transport);
        $this->regions = new RegionsResource($transport);
        $this->reviews = new ReviewsResource($transport);
        $this->tasks = new TasksResource($transport);
        $this->threads = new ThreadsResource($transport);
        $this->usage = new UsageResource($transport);
        $this->webhookEndpoints = new WebhookEndpointsResource($transport);
    }
}
