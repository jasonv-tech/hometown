<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\BelongsToSpecialtySubtype;
use Illuminate\Database\Eloquent\Model;

class ContractorSpecialty extends Model
{
    use BelongsToCompany;
    use BelongsToSpecialtySubtype;

    protected $fillable = ['company_id', 'specialty_subtype_id', 'level'];
}
