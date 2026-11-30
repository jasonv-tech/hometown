<?php

declare(strict_types=1);

// Only the dead-key scan differs from the package's defaults.
return [
    'searchcode' => [
        /**
         * Supported: 'php-parser', 'MyOwnServiceClass::name'
         */
        'service' => 'php-parser',

        /**
         * Files or directories to include in the dead code scan.
         */
        'paths' => array_values(array_filter([
            app_path(),
            resource_path(),
            base_path('packages/hometown/intelligence/src'),
        ], is_dir(...))),

        /**
         * Files or directories to exclude from the dead code scan.
         */
        'excluded_paths' => [],

        /**
         * Translation keys to exclude from dead code detection.
         * By default, the default Laravel translations are excluded.
         */
        'ignored_translations' => [
            'auth',
            'pagination',
            'passwords',
            'validation',
            // QuoteStepRenderer reads these by key at run time: 'pricing.steps.'.$step['key'].
            'pricing.steps',
            'pricing.units',
            'pricing.actions',
            'pricing.trades',
            'pricing.hours',
            // Read only by the private engine, which the open edition leaves out.
            'pricing.leak_redacted',
        ],

        'services' => [
            'php-parser' => [
                /**
                 * To speed up detection, all the results of the scan will be stored in a file.
                 * Feel free to change the path if needed.
                 */
                'cache_path' => storage_path('.translator.cache'),
            ],
        ],

    ],
];
