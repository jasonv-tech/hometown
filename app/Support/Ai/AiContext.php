<?php

declare(strict_types=1);

namespace App\Support\Ai;

use App\Enums\AiPurpose;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Str;
use Throwable;

/**
 * Who and what caused the calls of one request or one job. Bound as `scoped`, so the queue worker starts every job with
 * an empty one; a singleton would carry one job's user and trace into the next. `AssignRequestId` fills it for HTTP and
 * `SetsAiContext` for jobs. More in docs/internal/audit/AiContext.md.
 */
final class AiContext
{
    public const string TRACE_KEY = 'trace_id';

    private ?string $traceId = null;

    private ?int $userId = null;

    private ?int $companyId = null;

    private ?int $chatThreadId = null;

    private ?string $sessionHash = null;

    private ?string $ipHash = null;

    private ?int $apiTenantId = null;

    private ?AiPurpose $purpose = null;

    /** Set by `AssignRequestId`: only an HTTP request has a user to read. */
    private bool $inRequest = false;

    /** Set by `PublicChatGuard`: a website visitor, budgeted by turn. */
    private bool $guest = false;

    private bool $guestTurnCounted = false;

    public function traceId(): string
    {
        if ($this->traceId !== null) {
            return $this->traceId;
        }

        $inherited = Context::get(self::TRACE_KEY);

        return $this->traceId = is_string($inherited) && $inherited !== ''
            ? $inherited
            : $this->share('req_'.Str::ulid());
    }

    public function setTraceId(string $traceId): self
    {
        $this->traceId = $this->share($traceId);

        return $this;
    }

    public function markInRequest(): self
    {
        $this->inRequest = true;

        return $this;
    }

    /**
     * The user set by the job, or whoever the request authenticated as. The request id is assigned before
     * authentication runs, so it is read here, at the time of the call, and not in the middleware. More in
     * docs/internal/audit/AiContext.md.
     */
    public function userId(): ?int
    {
        if ($this->userId !== null) {
            return $this->userId;
        }

        if (! $this->inRequest) {
            return null;
        }

        try {
            $id = Auth::id();
        } catch (Throwable) {
            return null;
        }

        return is_numeric($id) ? (int) $id : null;
    }

    public function setUserId(?int $userId): self
    {
        $this->userId = $userId;

        return $this;
    }

    public function companyId(): ?int
    {
        return $this->companyId;
    }

    public function setCompanyId(?int $companyId): self
    {
        $this->companyId = $companyId;

        return $this;
    }

    public function chatThreadId(): ?int
    {
        return $this->chatThreadId;
    }

    public function setChatThreadId(?int $chatThreadId): self
    {
        $this->chatThreadId = $chatThreadId;

        return $this;
    }

    public function sessionHash(): ?string
    {
        return $this->sessionHash;
    }

    public function ipHash(): ?string
    {
        return $this->ipHash;
    }

    /**
     * A website visitor talking to the public chat. Only the chat's own doors mark it, so a webhook or any other
     * request with no user is never budgeted as a guest (a shared address like Telnyx's would starve). Both ids are
     * kept only as keyed hashes.
     */
    public function markGuest(string $sessionId, string $ip): self
    {
        $this->guest = true;
        $this->sessionHash = hash_hmac('sha256', $sessionId, (string) config('app.key'));
        $this->ipHash = hash_hmac('sha256', $ip, (string) config('app.key'));

        return $this;
    }

    public function isGuest(): bool
    {
        return $this->guest;
    }

    public function guestTurnCounted(): bool
    {
        return $this->guestTurnCounted;
    }

    public function countGuestTurn(): void
    {
        $this->guestTurnCounted = true;
    }

    public function apiTenantId(): ?int
    {
        return $this->apiTenantId;
    }

    public function setApiTenantId(?int $apiTenantId): self
    {
        $this->apiTenantId = $apiTenantId;

        return $this;
    }

    /**
     * Count every generic call made inside `$callback` under `$purpose`. Code shared by many features declares
     * `chat_main` or `other` because it does not know who called it; the caller does, and says so here. A call that
     * declared a specific purpose keeps it (see `resolve()`).
     *
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    public function withPurpose(AiPurpose $purpose, callable $callback): mixed
    {
        $previous = $this->purpose;
        $this->purpose = $purpose;

        try {
            return $callback();
        } finally {
            $this->purpose = $previous;
        }
    }

    public function resolve(AiPurpose $declared): AiPurpose
    {
        return $this->purpose instanceof AiPurpose && $declared->isGeneric() ? $this->purpose : $declared;
    }

    private function share(string $traceId): string
    {
        Context::add(self::TRACE_KEY, $traceId);

        return $traceId;
    }
}
