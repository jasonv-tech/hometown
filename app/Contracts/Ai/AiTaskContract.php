<?php

declare(strict_types=1);

namespace App\Contracts\Ai;

/**
 * One-off model tasks, by name. run() returns null when no assistant is configured or it did not
 * answer; each caller decides its own fallback.
 */
interface AiTaskContract
{
    public const string CHAT_GREETING = 'chat.greeting';

    public const string PROJECT_PLAN = 'project.plan';

    public const string LISTING_TAGS = 'listing.tags';

    public const string HELP_ANSWER = 'help.answer';

    public const string JOB_GUIDE = 'job.guide';

    public const string JOB_PARSE_TEXT = 'job.parse_text';

    public const string RECEIPT_PARSE = 'receipt.parse';

    public const string PUNCH_LIST_PHOTO = 'punch_list.photo';

    public const string LEADS_EXTRACT = 'leads.extract';

    public const string SEO_SERVICE_TEMPLATE = 'seo.service_template';

    public const string SEO_REGION_MODIFIER = 'seo.region_modifier';

    public const string SEO_REFRESH_TEMPLATE = 'seo.refresh_template';

    public const string SEARCH_EXPAND_TAGS = 'search.expand_tags';

    public const string PHOTO_ESTIMATE = 'photo.estimate';

    /** @param array<string, mixed> $input */
    public function run(string $task, array $input): mixed;
}
