<?php

declare(strict_types=1);

return [

    // OpenAI API Key and Organization.

    'api_key' => env('OPENAI_API_KEY'),
    'organization' => env('OPENAI_ORGANIZATION'),

    // OpenAI API Project.
    'project' => env('OPENAI_PROJECT'),

    // OpenAI Base URL.
    'base_uri' => env('OPENAI_BASE_URL'),

    // Request Timeout.

    'request_timeout' => env('OPENAI_REQUEST_TIMEOUT', 30),
];
