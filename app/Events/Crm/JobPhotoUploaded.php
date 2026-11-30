<?php

declare(strict_types=1);

namespace App\Events\Crm;

use App\Models\JobPhoto;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final readonly class JobPhotoUploaded
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(
        public JobPhoto $photo,
    ) {}
}
