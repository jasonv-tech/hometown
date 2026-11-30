<?php

// SPDX-FileCopyrightText: 2026 Hometown Workforce, LLC
// SPDX-License-Identifier: FSL-1.1-MIT
// Generated from the Hometown API contract 2026-10-05. Do not edit.

declare(strict_types=1);

namespace Hometown\Estimator\Resources;

use Hometown\Estimator\Http\Operation;
use Hometown\Estimator\Http\Transport;
use Hometown\Estimator\Types;

/**
 * Calls on plugins.
 *
 * @api
 *
 * @phpstan-import-type PluginInstallList from Types
 * @phpstan-import-type PluginSubmission from Types
 * @phpstan-import-type WritePluginSubmission from Types
 */
final readonly class PluginsResource
{
    public function __construct(private Transport $transport) {}

    /**
     * List a plugin's installs.
     *
     * The last 100 businesses that installed one of your plugins, with the scopes each granted.
     * Developer accounts only. Needs the `plugins:read` scope.
     *
     * @param  array{timeout?: float}  $options
     * @return PluginInstallList
     */
    public function listInstalls(string $id, array $options = []): array
    {
        /** @var PluginInstallList $answer */
        $answer = $this->transport->request(new Operation(
            method: 'GET',
            path: '/plugins/{id}/installs',
            pathParams: ['id' => $id],
        ), $options);

        return $answer;
    }

    /**
     * Send a plugin version for review.
     *
     * Review takes up to ten business days. Developer accounts only. Needs the `plugins:write` scope.
     *
     * @param  WritePluginSubmission  $body
     * @param  array{timeout?: float}  $options
     * @return PluginSubmission
     */
    public function submitVersion(string $id, array $body, array $options = []): array
    {
        /** @var PluginSubmission $answer */
        $answer = $this->transport->request(new Operation(
            method: 'POST',
            path: '/plugins/{id}/submissions',
            pathParams: ['id' => $id],
            body: $body,
        ), $options);

        return $answer;
    }
}
