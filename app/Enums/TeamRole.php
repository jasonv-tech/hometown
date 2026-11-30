<?php

declare(strict_types=1);

namespace App\Enums;

enum TeamRole: string
{
    case Owner = 'owner';
    case Dispatcher = 'dispatcher';
    case Csr = 'csr';
    case Tech = 'tech';
    case Viewer = 'viewer';

    public function canManageCustomers(): bool
    {
        return in_array($this, [self::Owner, self::Dispatcher, self::Csr], true);
    }

    public function canSendQuotes(): bool
    {
        return in_array($this, [self::Owner, self::Dispatcher, self::Csr], true);
    }

    public function canCreateAppointments(): bool
    {
        return in_array($this, [self::Owner, self::Dispatcher, self::Csr, self::Tech], true);
    }

    public function canViewAnalytics(): bool
    {
        return in_array($this, [self::Owner, self::Dispatcher], true);
    }

    public function canManageStripe(): bool
    {
        return $this === self::Owner;
    }

    public function canManageTeam(): bool
    {
        return $this === self::Owner;
    }

    public function canSendCampaigns(): bool
    {
        return $this === self::Owner;
    }
}
