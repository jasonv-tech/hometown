<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Support\PhoneInChat;
use App\Support\Typed;
use App\Support\ZipInText;

/** What the customer already typed in a thread: newest first, so a correction beats the typo it replaces. */
trait ReadsWhatTheCustomerTyped
{
    /** The newest ZIP the customer typed here. */
    public function typedZip(): ?string
    {
        return $this->firstInCustomerWords(ZipInText::in(...));
    }

    /** The newest phone number the customer typed here: only their own words count, never a number the assistant printed. */
    public function typedPhone(): ?string
    {
        return $this->firstInCustomerWords(PhoneInChat::in(...));
    }

    /** @param callable(string): ?string $read */
    private function firstInCustomerWords(callable $read): ?string
    {
        foreach ($this->messages()->where('role', 'user')->orderByDesc('id')->limit(25)->pluck('content') as $said) {
            $found = $read(Typed::string($said));
            if ($found !== null) {
                return $found;
            }
        }

        return null;
    }
}
