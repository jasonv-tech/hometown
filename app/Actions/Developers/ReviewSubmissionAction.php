<?php

declare(strict_types=1);

namespace App\Actions\Developers;

use App\Enums\Developers\SubmissionStatus;
use App\Enums\Store\PluginStatus;
use App\Models\Developers\PluginReviewNote;
use App\Models\Developers\PluginSubmission;
use App\Models\User;
use App\Support\Typed;
use Illuminate\Support\Facades\DB;

/**
 * The team's answer to a submission. Approving checks the sandbox first: a scope the manifest asks for and the
 * app never used becomes changes_requested, with a note saying which. An approved plugin is listed after three
 * real installs.
 */
final readonly class ReviewSubmissionAction
{
    public function execute(PluginSubmission $submission, User $reviewer, SubmissionStatus $answer, ?string $note = null): PluginSubmission
    {
        $unused = $answer === SubmissionStatus::Approved ? $this->unusedScopes($submission) : [];
        if ($unused !== []) {
            $answer = SubmissionStatus::ChangesRequested;
            $note = trim(($note ?? '').' The app asked for '.implode(', ', $unused).' and never used them in the sandbox. Drop them or show the calls that need them.');
        }

        return DB::transaction(static function () use ($submission, $reviewer, $answer, $note): PluginSubmission {
            $submission->forceFill(['status' => $answer, 'reviewer_id' => $reviewer->id, 'reviewed_at' => now()])->save();
            if (is_string($note) && trim($note) !== '') {
                PluginReviewNote::query()->create(['plugin_submission_id' => $submission->id, 'author_id' => $reviewer->id, 'body' => trim($note), 'visibility' => 'developer']);
            }

            if ($answer === SubmissionStatus::Approved) {
                $submission->plugin?->forceFill(['status' => PluginStatus::Review, 'version' => $submission->version, 'manifest' => $submission->manifest])->save();
            }

            return $submission;
        });
    }

    /** @return list<string> the manifest's scopes no call of the developer's apps used */
    private function unusedScopes(PluginSubmission $submission): array
    {
        $asked = array_values(array_filter((array) ($submission->manifest['scopes'] ?? []), is_string(...)));
        $clients = DB::table('oauth_clients')->where('developer_account_id', $submission->developer_account_id)->pluck('id');
        $used = array_map(Typed::string(...), DB::table('oauth_scope_usage')->whereIn('oauth_client_id', $clients)->where('requests', '>', 0)->distinct()->pluck('scope')->all());

        return array_values(array_diff($asked, $used));
    }
}
