<?php

declare(strict_types=1);

namespace App\Jobs\Moderation;

use App\Actions\Moderation\IssueStrikeAction;
use App\Actions\Moderation\ModerateContentAction;
use App\Contracts\Moderation\Moderated;
use App\Jobs\Concerns\SetsAiContext;
use App\Models\Moderation\ModerationEvent;
use App\Models\Moderation\UserStrike;
use App\Models\Notification;
use App\Models\Social\FeedPost;
use App\Models\User;
use App\Services\Moderation\ModerationResult;
use App\Support\Typed;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Support\Facades\Log;
use Throwable;

class ModerateContentJob implements ShouldQueue
{
    use Queueable;
    use SetsAiContext;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [10, 30, 120];

    public function __construct(public Model&Moderated $content, public ?int $authorId = null) {}

    /**
     * @return WithoutOverlapping[]
     */
    public function middleware(): array
    {
        $key = $this->content->getMorphClass().':'.Typed::string($this->content->getKey());

        return [new WithoutOverlapping($key)->expireAfter(120)];
    }

    public function handle(ModerateContentAction $moderation): void
    {
        $content = $this->content->fresh();
        if ($content === null) {
            return;
        }

        $authorId = Typed::id($this->authorId);
        $author = $authorId !== null ? User::query()->find($authorId) : null;
        // The post's author caused the check, whoever queued the sweep.
        $this->setAiContext(userId: $author?->id);
        $result = $moderation->execute($content, $author);
        if (! $result->isRejected() || ! $author instanceof User) {
            return;
        }

        $privacyOnly = self::onlyAPrivacySlip($result->flags);
        if ($content instanceof FeedPost) {
            $this->tellTheAuthor($content, $author, $privacyOnly);
        }

        // No strike for a borderline finding, nor for a customer's details in a photo: that is a slip, not abuse, and as
        // a major strike it would suspend a pro for a week with no word as to why.
        if ($result->severity !== ModerationEvent::SEVERITY_LOW && ! $privacyOnly) {
            $this->strike($author, $result);
        }
    }

    /**
     * A post that is not published says so, and why, rather than vanishing from the feed and the portfolio with no word
     * to the pro who posted it. More in docs/internal/audit/ModerateContentJob.md.
     */
    /**
     * Whether what got the content rejected is only a customer's details. Read from the flags, not the reason: the
     * reason is whichever category crossed first, so a screenshot with a faint borderline:csam score read as csam
     * (the owner's case again), and a nsfw photo behind a screenshot read as pii and went unpunished.
     *
     * @param  array<array-key, mixed>  $flags
     */
    public static function onlyAPrivacySlip(array $flags): bool
    {
        $hard = array_values(array_filter(
            array_filter($flags, is_string(...)),
            static fn (string $f): bool => ! str_starts_with($f, 'borderline:')
                && ! in_array($f, ['jargon_shield_applied', 'provider_unavailable', 'kill_switch_engaged'], true),
        ));

        return $hard !== [] && array_filter($hard, static fn (string $f): bool => ! str_starts_with($f, 'pii')) === [];
    }

    public function failed(?Throwable $e): void
    {
        Log::error('[ModerateContentJob] Final failure — flagging for manual review', [
            'content_type' => $this->content->getMorphClass(),
            'content_id' => $this->content->getKey(),
            'error' => $e?->getMessage(),
        ]);

        try {
            $this->content->fresh()?->markFlagged('moderation_job_failed');
        } catch (Throwable $throwable) {
            Log::error('[ModerateContentJob] Failed to flag content after job failure', [
                'error' => $throwable->getMessage(),
            ]);
        }
    }

    private function strike(User $author, ModerationResult $result): void
    {
        $eventId = Typed::id($result->eventId);
        resolve(IssueStrikeAction::class)->execute(
            user: $author,
            event: $eventId !== null ? ModerationEvent::query()->find($eventId) : null,
            severity: match ($result->severity) {
                ModerationEvent::SEVERITY_CRITICAL => UserStrike::SEVERITY_SEVERE,
                ModerationEvent::SEVERITY_HIGH => UserStrike::SEVERITY_MAJOR,
                default => UserStrike::SEVERITY_MINOR,
            },
            reasonCode: $result->reason,
        );
    }

    private function tellTheAuthor(FeedPost $post, User $author, bool $privacyOnly): void
    {
        $es = str_starts_with((string) ($author->language ?? 'en'), 'es');
        $why = $privacyOnly
            ? ($es ? 'una foto muestra datos de un cliente (nombre, dirección o teléfono)'
                : "a photo shows a customer's details (a name, an address or a phone number)")
            : ($es ? 'no cumple las reglas de la comunidad' : "it doesn't meet the community guidelines");

        Notification::create([
            'receiver_id' => $author->id,
            'notifiable_type' => FeedPost::class,
            'notifiable_id' => $post->id,
            'type' => 'post_not_published',
            'message' => $es
                ? "Tu publicación no se publicó porque {$why}. Publícala de nuevo con otras fotos."
                : "Your post wasn't published because {$why}. Post it again with other photos.",
            'is_read' => false,
        ]);
    }
}
