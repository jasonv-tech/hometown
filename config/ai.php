<?php

declare(strict_types=1);

return [
    'actions_async' => env('AI_ACTIONS_ASYNC', false),
    'queue' => env('AI_QUEUE_NAME', 'ai'),

    /**
     * Daily quotas of calls to the model, per subject, counted by App\Services\Ai\AiBudget inside the client before any
     * request leaves. A day is a UTC day. More in docs/internal/audit/ai.md.
     */
    'budget' => [
        // Signed-in user: every call. users.ai_daily_budget_override wins.
        'user_daily' => (int) env('AI_BUDGET_USER_DAILY', 600),
        // Website visitors: turns, not calls (a turn is one visitor message).
        'session_daily' => (int) env('AI_BUDGET_SESSION_DAILY', 30),
        'ip_daily' => (int) env('AI_BUDGET_IP_DAILY', 60),
        'guests_daily' => (int) env('AI_BUDGET_GUESTS_DAILY', 5000),
        // Jobs and commands with no user: every call, per purpose.
        'system_daily' => (int) env('AI_BUDGET_SYSTEM_DAILY', 2000),
    ],

    /**
     * How much GPT-6 thinks before answering on chat/completions, per purpose: none, low, medium or high. 'none'
     * answers straight away, like the models every caller was written for; a call with function tools always gets
     * 'none' (the API refuses tools otherwise). More in docs/internal/audit/ai.md.
     */
    'reasoning_effort' => [
        'default' => env('AI_REASONING_EFFORT', 'none'),
    ],
];
