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
 * Calls on webhook endpoints.
 *
 * @api
 *
 * @phpstan-import-type CreateWebhookEndpoint from Types
 * @phpstan-import-type Event from Types
 * @phpstan-import-type UpdateWebhookEndpoint from Types
 * @phpstan-import-type WebhookEndpoint from Types
 * @phpstan-import-type WebhookEndpointList from Types
 */
final readonly class WebhookEndpointsResource
{
    public function __construct(private Transport $transport) {}

    /**
     * Create a webhook endpoint.
     *
     * Hometown checks the URL before it is saved. It must use HTTPS on port 443 or 1024 to 65535,
     * resolve to public addresses only and answer without a redirect. An environment has at most 16
     * active endpoints. The answer carries the signing secret, which is not shown again. This
     * operation takes no Idempotency-Key, so the secret is never stored for a replay.
     *
     * @param CreateWebhookEndpoint $body
     * @param array{timeout?: float} $options
     *
     * @return WebhookEndpoint
     */
    public function create(array $body, array $options = []): array
    {
        /** @var WebhookEndpoint $answer */
        $answer = $this->transport->request(new Operation(
            method: 'POST',
            path: '/webhook_endpoints',
            body: $body,
        ), $options);

        return $answer;
    }

    /**
     * Delete a webhook endpoint.
     *
     * Deliveries still waiting for it are dropped, and its delivery history goes with it.
     *
     * @param array{timeout?: float} $options
     */
    public function delete(string $id, array $options = []): void
    {
        $this->transport->request(new Operation(
            method: 'DELETE',
            path: '/webhook_endpoints/{id}',
            pathParams: ['id' => $id],
        ), $options);
    }

    /**
     * Get a webhook endpoint.
     *
     * @param array{timeout?: float} $options
     *
     * @return WebhookEndpoint
     */
    public function retrieve(string $id, array $options = []): array
    {
        /** @var WebhookEndpoint $answer */
        $answer = $this->transport->request(new Operation(
            method: 'GET',
            path: '/webhook_endpoints/{id}',
            pathParams: ['id' => $id],
        ), $options);

        return $answer;
    }

    /**
     * List webhook endpoints.
     *
     * The endpoints of the key's environment, newest first.
     *
     * @param array{timeout?: float} $options
     *
     * @return WebhookEndpointList
     */
    public function list(?int $limit = null, ?string $startingAfter = null, array $options = []): array
    {
        /** @var WebhookEndpointList $answer */
        $answer = $this->transport->request(new Operation(
            method: 'GET',
            path: '/webhook_endpoints',
            query: ['limit' => $limit, 'starting_after' => $startingAfter],
        ), $options);

        return $answer;
    }

    /**
     * Rotate the signing secret.
     *
     * A new secret signs every delivery from now on. For 24 hours the previous secret signs too, as a
     * second v1 in Hometown-Signature, so receivers can switch without missing an event.
     *
     * @param array{timeout?: float} $options
     *
     * @return WebhookEndpoint
     */
    public function rotateSecret(string $id, array $options = []): array
    {
        /** @var WebhookEndpoint $answer */
        $answer = $this->transport->request(new Operation(
            method: 'POST',
            path: '/webhook_endpoints/{id}/rotate_secret',
            pathParams: ['id' => $id],
        ), $options);

        return $answer;
    }

    /**
     * Send a test event.
     *
     * Sends webhook.test to this endpoint, signed like any event, whatever events it subscribes to and
     * even while it is disabled. It is tried once and never retried; GET the event to read the answer.
     *
     * @param array{timeout?: float} $options
     *
     * @return Event
     */
    public function test(string $id, array $options = []): array
    {
        /** @var Event $answer */
        $answer = $this->transport->request(new Operation(
            method: 'POST',
            path: '/webhook_endpoints/{id}/test',
            pathParams: ['id' => $id],
        ), $options);

        return $answer;
    }

    /**
     * Update a webhook endpoint.
     *
     * Change the URL, the description or the events, or enable or disable the endpoint. A new URL is
     * checked like on create.
     *
     * @param UpdateWebhookEndpoint $body
     * @param array{timeout?: float} $options
     *
     * @return WebhookEndpoint
     */
    public function update(string $id, array $body, array $options = []): array
    {
        /** @var WebhookEndpoint $answer */
        $answer = $this->transport->request(new Operation(
            method: 'PATCH',
            path: '/webhook_endpoints/{id}',
            pathParams: ['id' => $id],
            body: $body,
        ), $options);

        return $answer;
    }
}
