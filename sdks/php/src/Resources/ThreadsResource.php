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
 * Calls on threads.
 *
 * @api
 *
 * @phpstan-import-type ThreadMessage from Types
 * @phpstan-import-type ThreadMessageList from Types
 * @phpstan-import-type WriteThreadMessage from Types
 */
final readonly class ThreadsResource
{
    public function __construct(private Transport $transport) {}

    /**
     * List messages.
     *
     * The messages the customer sees. Needs the `messages:read` scope.
     *
     * @param  array{timeout?: float}  $options
     * @return ThreadMessageList
     */
    public function listMessages(string $id, ?int $limit = null, ?string $startingAfter = null, array $options = []): array
    {
        /** @var ThreadMessageList $answer */
        $answer = $this->transport->request(new Operation(
            method: 'GET',
            path: '/threads/{id}/messages',
            pathParams: ['id' => $id],
            query: ['limit' => $limit, 'starting_after' => $startingAfter],
        ), $options);

        return $answer;
    }

    /**
     * List conversations.
     *
     * The pro's conversations, without the assistant's actions. Needs the `messages:read` scope.
     *
     * @param  array{timeout?: float}  $options
     */
    public function list(?string $updatedSince = null, array $options = []): void
    {
        $this->transport->request(new Operation(
            method: 'GET',
            path: '/threads',
            query: ['updated_since' => $updatedSince],
        ), $options);
    }

    /**
     * Send a message.
     *
     * Written as the pro; on a text conversation it goes out by SMS. Needs the `messages:write` scope.
     *
     * @param  WriteThreadMessage  $body
     * @param  array{timeout?: float}  $options
     * @return ThreadMessage
     */
    public function sendMessage(string $id, array $body, array $options = []): array
    {
        /** @var ThreadMessage $answer */
        $answer = $this->transport->request(new Operation(
            method: 'POST',
            path: '/threads/{id}/messages',
            pathParams: ['id' => $id],
            body: $body,
        ), $options);

        return $answer;
    }
}
