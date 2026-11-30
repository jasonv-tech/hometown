<?php

declare(strict_types=1);

namespace App\Support;

/** The numbers of a text conversation: E.164 on every SMS path, and the key a customer and a line share. */
final class TextLine
{
    /** NANP-aware: ten digits are a US number. */
    public static function e164(string $raw): string
    {
        $digits = (string) preg_replace('/\D+/', '', $raw);

        return strlen($digits) === 10 ? '+1'.$digits : '+'.$digits;
    }

    public static function sessionKey(string $customerE164, string $businessE164): string
    {
        return "sms:{$customerE164}|{$businessE164}";
    }
}
