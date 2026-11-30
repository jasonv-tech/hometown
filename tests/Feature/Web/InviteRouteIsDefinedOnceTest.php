<?php

declare(strict_types=1);

namespace Tests\Feature\Web;

use Illuminate\Support\Facades\Route;
use Symfony\Component\Finder\Finder;
use Tests\TestCase;

/**
 * `/invite/{code}` was declared twice, for two kinds of invitation, and
 * Laravel kept the second without a word: the route list only ever shows
 * one, which is why nobody saw it. So this reads the route files.
 */
final class InviteRouteIsDefinedOnceTest extends TestCase
{
    public function test_invite_code_is_declared_once(): void
    {
        $declarations = 0;
        foreach ((new Finder)->files()->in(base_path('routes'))->name('*.php') as $file) {
            $declarations += (int) preg_match_all("~Route::get\\(\\s*'/invite/\\{code\\}'~", $file->getContents());
        }

        $this->assertSame(1, $declarations);
        $this->assertSame('invite.landing', Route::getRoutes()->getByName('invite.landing')?->getName());
    }
}
