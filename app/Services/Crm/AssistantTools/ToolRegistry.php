<?php

declare(strict_types=1);

namespace App\Services\Crm\AssistantTools;

use App\Models\User;
use App\Support\Typed;
use stdClass;

class ToolRegistry
{
    /** The tools the assistant can call, as the model reads them. */
    private const array DEFINITIONS = [
        [
            'type' => 'function',
            'function' => [
                'name' => 'get_active_projects',
                'description' => "Get the contractor's active projects/appointments (in progress, confirmed, or pending)",
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'status' => ['type' => 'string', 'enum' => ['in_progress', 'confirmed', 'pending', 'all'], 'description' => 'Filter by status. Default: all active statuses'],
                        'limit' => ['type' => 'integer', 'description' => 'Max results to return. Default: 10'],
                    ],
                    'required' => [],
                ],
            ],
        ],
        [
            'type' => 'function',
            'function' => [
                'name' => 'get_unpaid_invoices',
                'description' => 'Get unpaid/overdue invoices for the contractor',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'status' => ['type' => 'string', 'enum' => ['overdue', 'all'], 'description' => 'All unpaid invoices, or only the overdue ones'],
                        'limit' => ['type' => 'integer', 'description' => 'Max results. Default: 10'],
                    ],
                    'required' => [],
                ],
            ],
        ],
        [
            'type' => 'function',
            'function' => [
                'name' => 'get_recent_leads',
                'description' => 'Get recent leads/opportunities for the contractor',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'status' => ['type' => 'string', 'enum' => ['new', 'qualifying', 'qualified', 'all'], 'description' => 'Filter by lead status'],
                        'limit' => ['type' => 'integer', 'description' => 'Max results. Default: 10'],
                    ],
                    'required' => [],
                ],
            ],
        ],
        [
            'type' => 'function',
            'function' => [
                'name' => 'get_sales_metrics',
                'description' => "How the business did in a period, counted as the pro's home page counts it: work_done is what the finished jobs were charged, collected is what customers paid in the period, and unpriced_jobs are finished jobs with no price yet, left out of work_done and the average. Name each figure for what it is. Use the most specific period that matches the user's request.",
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'period' => ['type' => 'string', 'enum' => ['today', 'yesterday', 'last_7_days', 'this_week', 'last_week', 'last_30_days', 'this_month', 'last_month', 'last_3_months', 'last_6_months', 'ytd', 'last_year', 'all_time'], 'description' => 'Time period for metrics. Default: this_month'],
                    ],
                    'required' => [],
                ],
            ],
        ],
        [
            'type' => 'function',
            'function' => [
                'name' => 'get_upcoming_appointments',
                'description' => 'Get upcoming scheduled appointments/jobs',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'days_ahead' => ['type' => 'integer', 'description' => 'How many days ahead to look. Default: 7'],
                        'limit' => ['type' => 'integer', 'description' => 'Max results. Default: 10'],
                    ],
                    'required' => [],
                ],
            ],
        ],
        [
            'type' => 'function',
            'function' => [
                'name' => 'get_pipeline_summary',
                'description' => 'Get deal pipeline summary grouped by stage with counts and values',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [],
                ],
            ],
        ],
        [
            'type' => 'function',
            'function' => [
                'name' => 'get_tasks_due',
                'description' => 'Get tasks that are due or overdue',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'filter' => ['type' => 'string', 'enum' => ['overdue', 'today', 'this_week', 'all'], 'description' => 'Filter tasks. Default: today'],
                        'limit' => ['type' => 'integer', 'description' => 'Max results. Default: 10'],
                    ],
                    'required' => [],
                ],
            ],
        ],
        [
            'type' => 'function',
            'function' => [
                'name' => 'get_quote_stats',
                'description' => 'Get quote statistics: sent, approved, win rate, pending value',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'period' => ['type' => 'string', 'enum' => ['today', 'yesterday', 'last_7_days', 'this_week', 'last_week', 'last_30_days', 'this_month', 'last_month', 'last_3_months', 'ytd', 'all_time'], 'description' => 'Time period. Default: this_month'],
                    ],
                    'required' => [],
                ],
            ],
        ],
        [
            'type' => 'function',
            'function' => [
                'name' => 'get_customer_insights',
                'description' => 'Get customer insights: high value, dormant, at-risk, or recent customers',
                'parameters' => [
                    'type' => 'object',
                    'properties' => [
                        'type' => ['type' => 'string', 'enum' => ['high_value', 'dormant', 'recent', 'all'], 'description' => 'Type of insight. Default: all'],
                        'limit' => ['type' => 'integer', 'description' => 'Max results. Default: 10'],
                    ],
                    'required' => [],
                ],
            ],
        ],
    ];

    /**
     * @var array<string, class-string>
     */
    private array $executors = [
        'get_active_projects' => GetActiveProjects::class,
        'get_unpaid_invoices' => GetUnpaidInvoices::class,
        'get_recent_leads' => GetRecentLeads::class,
        'get_sales_metrics' => GetSalesMetrics::class,
        'get_upcoming_appointments' => GetUpcomingAppointments::class,
        'get_pipeline_summary' => GetPipelineSummary::class,
        'get_tasks_due' => GetTasksDue::class,
        'get_quote_stats' => GetQuoteStats::class,
        'get_customer_insights' => GetCustomerInsights::class,
    ];

    /**
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    public function execute(string $toolName, array $params, User $user): array
    {
        $class = $this->executors[$toolName] ?? null;
        if ($class === null) {
            return ['error' => "Unknown tool: {$toolName}"];
        }

        $companyId = Typed::int($user->companies()->value('id'));
        $tool = resolve($class);
        if ($companyId === 0 || ! is_callable($tool)) {
            return ['error' => 'No company found for user'];
        }

        return Typed::keyed($tool($companyId, $params));
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function definitions(): array
    {
        // A tool with no parameters still names an empty JSON object, not an empty list.
        return array_map(static function (array $tool): array {
            if (data_get($tool, 'function.parameters.properties') === []) {
                $tool['function']['parameters']['properties'] = new stdClass;
            }

            return $tool;
        }, self::DEFINITIONS);
    }
}
