<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Contracts\Entitlements\EntitlementResolverContract;
use App\Models\Platform\ApiTenant;
use App\Support\Typed;
use Illuminate\Database\Eloquent\Casts\Attribute;

/** An account that is both a customer and a pro, and which of the two it is working as. */
trait SwitchesProfiles
{
    /** Both a customer and a pro, once the pro's onboarding is done. */
    public function mayUseBothProfiles(): bool
    {
        return $this->is_dual_profile === true && $this->is_contractor === true && $this->contractorOnboardingProgress?->is_completed === true;
    }

    /**
     * Check if user is currently in client mode
     */
    public function isInClientMode(): bool
    {
        return $this->active_profile === 'client';
    }

    /**
     * Check if user is currently in contractor mode
     */
    public function isInContractorMode(): bool
    {
        return $this->active_profile === 'contractor';
    }

    /**
     * Check if user can become a contractor
     */
    public function canBecomeContractor(): bool
    {
        return $this->is_contractor !== true && $this->is_dual_profile !== true;
    }

    /**
     * Check if user can become a client (contractor wanting to also be a client)
     */
    public function canBecomeClient(): bool
    {
        // Pure contractor (not dual-profile) can become a client
        return $this->is_contractor === true && $this->is_dual_profile !== true;
    }

    /**
     * Check if user should see client features based on current profile
     */
    public function shouldShowClientFeatures(): bool
    {
        if (($this->is_contractor !== true)) {
            // Pure client
            return true;
        }

        if ($this->is_dual_profile === true) {
            return $this->active_profile === 'client';
        }

        // Pure contractor
        return false;
    }

    /**
     * Check if user should see contractor features based on current profile
     */
    public function shouldShowContractorFeatures(): bool
    {
        if (($this->is_contractor !== true)) {
            // Pure client
            return false;
        }

        if ($this->is_dual_profile === true) {
            return $this->active_profile === 'contractor';
        }

        // Pure contractor
        return true;
    }

    /**
     * Get the profile context for frontend
     *
     * @return array<string, mixed>
     */
    public function getProfileContext(): array
    {
        return [
            'canSwitch' => $this->mayUseBothProfiles(),
            'activeProfile' => $this->active_profile,
            'isDualProfile' => $this->is_dual_profile,
            'isContractor' => $this->is_contractor,
            'canBecomeContractor' => $this->canBecomeContractor(),
            'canBecomeClient' => $this->canBecomeClient(),
            // The owner of an Estimate API tenant finds its keys from the account menu.
            'hasApiAccess' => ApiTenant::where('owner_user_id', $this->id)->exists(),
            // The paths of the portal panels the team switched off for this pro, which the menu leaves out.
            'closedPaths' => $this->is_contractor === true ? $this->closedPaths() : [],
        ];
    }

    /** @return list<string> the paths, from the root, that EnsurePanelIsOn closes for this account */
    private function closedPaths(): array
    {
        $open = resolve(EntitlementResolverContract::class)->featuresFor($this);
        $closed = [];
        foreach (config()->array('capabilities.panels') as $key => $panel) {
            if (! in_array($key, $open, true)) {
                foreach ((array) data_get($panel, 'paths', []) as $path) {
                    $closed[] = '/'.Typed::string($path);
                }
            }
        }

        return $closed;
    }

    /**
     * Accessor for can_switch_profiles attribute
     */
    /** @return Attribute<bool, never> */
    protected function canSwitchProfiles(): Attribute
    {
        return Attribute::make(get: fn (): bool => $this->mayUseBothProfiles());
    }
}
