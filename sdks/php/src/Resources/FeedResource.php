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
 * Calls on feed.
 *
 * @api
 *
 * @phpstan-import-type Post from Types
 * @phpstan-import-type PostList from Types
 * @phpstan-import-type Reaction from Types
 * @phpstan-import-type WritePost from Types
 * @phpstan-import-type WriteReaction from Types
 */
final readonly class FeedResource
{
    public function __construct(private Transport $transport) {}

    /**
     * Post.
     *
     * Every post made through the API is moderated before it shows; the answer is 202 with
     * moderation_status pending. Ten social writes a minute. Needs the `social:write` scope.
     *
     * @param  WritePost  $body
     * @param  array{timeout?: float}  $options
     * @return Post
     */
    public function createPost(array $body, array $options = []): array
    {
        /** @var Post $answer */
        $answer = $this->transport->request(new Operation(
            method: 'POST',
            path: '/feed/posts',
            body: $body,
        ), $options);

        return $answer;
    }

    /**
     * Delete a post.
     *
     * One of the pro's posts. Needs the `social:write` scope.
     *
     * @param  array{timeout?: float}  $options
     */
    public function deletePost(string $id, array $options = []): void
    {
        $this->transport->request(new Operation(
            method: 'DELETE',
            path: '/feed/posts/{id}',
            pathParams: ['id' => $id],
        ), $options);
    }

    /**
     * Get a post.
     *
     * A published post, or one of the pro's. Needs the `social:read` scope.
     *
     * @param  array{timeout?: float}  $options
     * @return Post
     */
    public function retrievePost(string $id, array $options = []): array
    {
        /** @var Post $answer */
        $answer = $this->transport->request(new Operation(
            method: 'GET',
            path: '/feed/posts/{id}',
            pathParams: ['id' => $id],
        ), $options);

        return $answer;
    }

    /**
     * List the feed.
     *
     * Published posts, from connections (following) or everyone (discover). Needs the `social:read`
     * scope.
     *
     * @param  'following'|'discover'|null  $tab
     * @param  array{timeout?: float}  $options
     * @return PostList
     */
    public function list(?int $limit = null, ?string $startingAfter = null, ?string $tab = null, array $options = []): array
    {
        /** @var PostList $answer */
        $answer = $this->transport->request(new Operation(
            method: 'GET',
            path: '/feed',
            query: ['limit' => $limit, 'starting_after' => $startingAfter, 'tab' => $tab],
        ), $options);

        return $answer;
    }

    /**
     * React.
     *
     * Reacts to a published post. Needs the `social:write` scope.
     *
     * @param  WriteReaction  $body
     * @param  array{timeout?: float}  $options
     * @return Reaction
     */
    public function react(string $id, array $body, array $options = []): array
    {
        /** @var Reaction $answer */
        $answer = $this->transport->request(new Operation(
            method: 'POST',
            path: '/feed/posts/{id}/reactions',
            pathParams: ['id' => $id],
            body: $body,
        ), $options);

        return $answer;
    }

    /**
     * Remove a reaction.
     *
     * Takes the pro's reaction back. Needs the `social:write` scope.
     *
     * @param  array{timeout?: float}  $options
     */
    public function removeReaction(string $id, string $kind, array $options = []): void
    {
        $this->transport->request(new Operation(
            method: 'DELETE',
            path: '/feed/posts/{id}/reactions/{kind}',
            pathParams: ['id' => $id, 'kind' => $kind],
        ), $options);
    }
}
