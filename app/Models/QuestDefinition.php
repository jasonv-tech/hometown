<?php

declare(strict_types=1);

namespace App\Models;

class QuestDefinition extends AbstractModel
{
    protected $table = 'quest_definitions';

    protected $fillable = ['code', 'title', 'description', 'xp_value', 'category'];
}
