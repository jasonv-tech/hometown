<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Why a call to the model was made. Every row of `ai_usage_events` carries one,
 * and E2 prices a credit from the rows of a single purpose, so a call counted
 * under the wrong one skews the price of everything else.
 */
enum AiPurpose: string
{
    case ChatMain = 'chat_main';
    case ScopeExtractor = 'scope_extractor';
    case Extras = 'extras';
    case VisionDescriber = 'vision_describer';
    case Guide = 'guide';
    case Receipt = 'receipt';
    case Parse = 'parse';
    case Research = 'research';
    case Moderation = 'moderation';
    case Seo = 'seo';
    case CallCopilot = 'call_copilot';
    case Sms = 'sms';
    case PunchList = 'punch_list';
    case Summary = 'summary';
    case Ranking = 'ranking';
    // Not in the rail's list, which predates them: the judge that checks a
    // booking was accepted, and the contractor's in-app assistant. Counted
    // apart so neither inflates the chat turn E2 prices.
    case SchedulingGate = 'scheduling_gate';
    case Assistant = 'assistant';
    // The model reads what the customer means and which sentences of a reply break a rule.
    case ConversationReading = 'conversation_reading';
    case ReplyReview = 'reply_review';
    // The nightly customer health score and the weekly churn risk: scheduled, up to 500 customers each.
    case CustomerHealth = 'customer_health';
    case ChurnRisk = 'churn_risk';
    case Other = 'other';

    /**
     * A purpose declared by shared code that does not know who called it. Only
     * these can be relabelled by `AiContext::withPurpose()`; a specific purpose
     * belongs to the call itself.
     */
    public function isGeneric(): bool
    {
        return $this === self::ChatMain || $this === self::Other;
    }

    /** How the AI health page names it. */
    public function label(): string
    {
        return match ($this) {
            self::ChatMain => 'Chat replies',
            self::ScopeExtractor => 'Reading the job details',
            self::Extras => 'Extra jobs in a request',
            self::VisionDescriber => 'Photo estimator',
            self::Guide => 'How To guide',
            self::Receipt => 'Receipt reader',
            self::Parse => 'Job text parser',
            self::Research => 'Rate research',
            self::Moderation => 'Moderation',
            self::Seo => 'SEO content',
            self::CallCopilot => 'Call Panel copilot',
            self::Sms => 'SMS conversation',
            self::PunchList => 'Punch list reader',
            self::Summary => 'Summaries',
            self::Ranking => 'Provider ranking',
            self::SchedulingGate => 'Booking confirmation check',
            self::Assistant => 'Contractor assistant',
            self::ConversationReading => 'Customer message reading',
            self::ReplyReview => 'Reply review',
            self::CustomerHealth => 'Customer health score',
            self::ChurnRisk => 'Churn risk',
            self::Other => 'Other',
        };
    }
}
