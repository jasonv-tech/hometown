<?php

// SPDX-FileCopyrightText: 2026 Hometown Workforce, LLC
// SPDX-License-Identifier: FSL-1.1-MIT

declare(strict_types=1);

namespace Hometown\Estimator\Tests;

use Hometown\Estimator\ApiVersion;
use Hometown\Estimator\Version;
use PHPUnit\Framework\TestCase;

final class VersionTest extends TestCase
{
    public function test_the_version_follows_the_yyyy_m_patch_scheme(): void
    {
        $this->assertMatchesRegularExpression('/^20\d{2}\.(?:[1-9]|1[0-2])\.\d+$/', Version::SDK);
    }

    public function test_an_api_version_date_is_pinned(): void
    {
        $this->assertMatchesRegularExpression('/^20\d{2}-\d{2}-\d{2}$/', ApiVersion::VALUE);
    }
}
