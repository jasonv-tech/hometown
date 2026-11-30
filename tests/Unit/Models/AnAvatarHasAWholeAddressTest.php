<?php

declare(strict_types=1);

namespace Tests\Unit\Models;

use App\Models\User;
use Tests\TestCase;

/** Messages sent "avatars/….jpg" as it was stored, and the page asked for it under /portal/contractor. */
final class AnAvatarHasAWholeAddressTest extends TestCase
{
    public function test_a_stored_picture_is_served_from_the_public_disk_and_a_photo_address_stays_whole(): void
    {
        $this->assertStringEndsWith('/storage/avatars/jane.jpg', (string) (new User(['profile_picture' => 'avatars/jane.jpg']))->avatar_url);
        $this->assertStringStartsWith('http', (string) (new User(['profile_picture' => 'avatars/jane.jpg']))->avatar_url);
        $this->assertSame('https://lh3.googleusercontent.com/a/photo', (new User(['profile_picture' => 'https://lh3.googleusercontent.com/a/photo']))->avatar_url);
        $this->assertNull((new User)->avatar_url);
    }
}
