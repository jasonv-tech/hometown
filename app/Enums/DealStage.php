<?php

declare(strict_types=1);

namespace App\Enums;

enum DealStage: string
{
    case New = 'new';
    case Contacted = 'contacted';
    case Estimated = 'estimated';
    case ProposalSent = 'proposal_sent';
    case Won = 'won';
    case Lost = 'lost';
    case Stalled = 'stalled';

    public function label(): string
    {
        return match ($this) {
            self::New => 'New',
            self::Contacted => 'Contacted',
            self::Estimated => 'Estimated',
            self::ProposalSent => 'Proposal Sent',
            self::Won => 'Won',
            self::Lost => 'Lost',
            self::Stalled => 'Stalled',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::New => 'blue',
            self::Contacted => 'sky',
            self::Estimated => 'amber',
            self::ProposalSent => 'violet',
            self::Won => 'emerald',
            self::Lost => 'red',
            self::Stalled => 'slate',
        };
    }
}
