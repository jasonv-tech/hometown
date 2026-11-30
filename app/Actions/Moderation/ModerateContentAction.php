<?php

declare(strict_types=1);

namespace App\Actions\Moderation;

use App\Contracts\Moderation\Moderated;
use App\Jobs\Moderation\ModerateContentJob;
use App\Models\Moderation\ModerationEvent;
use App\Models\User;
use App\Services\Moderation\ModerationResult;
use App\Services\Moderation\ModerationService;
use Illuminate\Database\Eloquent\Model;

/** Checks a post, comment or profile with the words and the images it carries, and marks it by the worst of what was found. */
final readonly class ModerateContentAction
{
    public function __construct(private ModerationService $moderation) {}

    public function execute(Model&Moderated $content, ?User $author = null): ModerationResult
    {

        if (! $this->moderation->isEnabled()) {
            return $this->hold($content, $author);
        }

        $body = $this->textOf($content);
        $images = $content->mediaForModeration();
        $results = [];
        if ($body !== null && trim($body) !== '') {
            $results[] = $this->moderation->moderateText($body, $author, $content);
        }

        foreach ($images as $image) {
            $results[] = $this->moderation->moderateImage($image['path'], $image['disk'], $author, $content);
        }

        if ($results === []) {
            $approved = ModerationResult::approved();
            $event = $this->moderation->writeEvent([
                'content' => $content, 'author_id' => $author?->id, 'type' => ModerationEvent::TYPE_TEXT, 'provider' => 'manual',
                'action' => $approved->action, 'severity' => $approved->severity, 'classifications' => $approved->classifications, 'flags' => $approved->flags,
            ]);
            $content->markApproved(null, $event);

            return $approved;
        }

        return $this->apply($content, $this->worst($results));
    }

    /** With moderation switched off, everything waits for the team. */
    private function hold(Model&Moderated $content, ?User $author): ModerationResult
    {
        $event = $this->moderation->writeEvent([
            'content' => $content, 'author_id' => $author?->id, 'type' => ModerationEvent::TYPE_TEXT, 'provider' => 'manual',
            'action' => ModerationEvent::ACTION_FLAGGED, 'severity' => ModerationEvent::SEVERITY_LOW, 'flags' => ['kill_switch_engaged'],
        ]);
        $content->markFlagged('kill_switch_engaged', $event);

        return ModerationResult::flagged('kill_switch_engaged', ['kill_switch_engaged'], [], $event->id);
    }

    private function textOf(Model $content): ?string
    {
        foreach (['body', 'content', 'description', 'text', 'message', 'title'] as $field) {
            $value = $content->getAttribute($field);
            if (is_string($value)) {
                return $value;
            }
        }

        return null;
    }

    /**
     * Among rejections, one for something other than a customer's details comes first: a nsfw photo posted behind a
     * screenshot of the customer's texts must not be judged as the screenshot.
     *
     * @param  non-empty-list<ModerationResult>  $results
     */
    private function worst(array $results): ModerationResult
    {
        $rank = static fn (ModerationResult $result): int => match ($result->action) {
            ModerationEvent::ACTION_REJECTED, ModerationEvent::ACTION_OVERRIDE_REJECT => ModerateContentJob::onlyAPrivacySlip($result->flags) ? 3 : 4,
            ModerationEvent::ACTION_FLAGGED => 2,
            default => 1,
        };
        usort($results, static fn (ModerationResult $a, ModerationResult $b): int => $rank($b) <=> $rank($a));

        return $results[0];
    }

    private function apply(Model&Moderated $content, ModerationResult $result): ModerationResult
    {
        $event = $result->eventId !== null ? ModerationEvent::query()->find($result->eventId) : null;
        if ($result->isApproved()) {
            $content->markApproved($result->reason, $event);
        } elseif ($result->isRejected()) {
            $content->markRejected($result->reason ?? 'unspecified', $event);
        } else {
            $content->markFlagged($result->reason ?? 'manual_review', $event);
        }

        return $result;
    }
}
