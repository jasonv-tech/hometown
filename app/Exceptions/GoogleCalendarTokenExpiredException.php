<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Models\User;
use Exception;

class GoogleCalendarTokenExpiredException extends Exception
{
    public function __construct(public User $user)
    {
        parent::__construct("Google Calendar token expired for user {$this->user->id}. User needs to reconnect.");
    }
}
