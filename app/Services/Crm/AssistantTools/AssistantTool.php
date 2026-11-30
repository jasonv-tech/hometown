<?php

declare(strict_types=1);

namespace App\Services\Crm\AssistantTools;

use App\Support\Typed;

/** A read-only look at one company's CRM that the assistant may call, by the name ToolRegistry gives it. */
abstract class AssistantTool
{
    /**
     * What the tool found, for the arguments the model sent.
     *
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    abstract public function __invoke(int $companyId, array $params): array;

    /** @param  array<string, mixed>  $params */
    protected static function status(array $params): string
    {
        return Typed::string($params['status'] ?? null, 'all');
    }

    /**
     * How many rows the model asked for: ten unless it says, never more than 25.
     *
     * @param  array<string, mixed>  $params
     */
    protected static function limit(array $params): int
    {
        return min(Typed::int($params['limit'] ?? null, 10), 25);
    }

    /** @param  array<string, mixed>  $params */
    protected static function period(array $params): string
    {
        return Typed::string($params['period'] ?? null, 'this_month');
    }
}
