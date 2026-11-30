<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\ChatMessage;
use App\Models\ContractorConnection;
use App\Models\Invoice;
use App\Models\JobReferral;
use App\Policies\ChatMessagePolicy;
use App\Policies\ContractorConnectionPolicy;
use App\Policies\InvoicePolicy;
use App\Policies\JobReferralPolicy;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The model to policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        ChatMessage::class => ChatMessagePolicy::class,
        Invoice::class => InvoicePolicy::class,
        JobReferral::class => JobReferralPolicy::class,
        ContractorConnection::class => ContractorConnectionPolicy::class,
    ];

    /**
     * Register any authentication / authorization services.
     */
    public function boot(): void
    {
        $this->registerPolicies();
    }
}
