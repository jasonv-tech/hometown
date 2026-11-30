<?php

declare(strict_types=1);

namespace App\Enums\Developers;

/** Where a plugin version is on its way through review. */
enum SubmissionStatus: string
{
    case Draft = 'draft';
    case Submitted = 'submitted';
    case InReview = 'in_review';
    case ChangesRequested = 'changes_requested';
    case Approved = 'approved';
    case Rejected = 'rejected';
}
