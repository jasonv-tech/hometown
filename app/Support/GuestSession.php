<?php

declare(strict_types=1);

namespace App\Support;

/**
 * A website visitor's chat: the id their browser makes up for it, and the thread that goes with it. Text conversations
 * are stored with the same two columns (is_guest and session_id) under an id anyone who knows both phone numbers can
 * write down, sms:+customer|+business. More in docs/internal/audit/GuestSession.md.
 */
final class GuestSession
{
    public const string PATTERN = '/^guest_\d{10,16}_[a-z0-9]{1,16}$/';

    /** @return list<string> */
    public static function rules(): array
    {
        return ['required', 'string', 'regex:'.self::PATTERN];
    }
}
