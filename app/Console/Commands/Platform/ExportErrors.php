<?php

declare(strict_types=1);

namespace App\Console\Commands\Platform;

use App\Exceptions\PublicApi\Problem;
use Illuminate\Console\Command;
use JsonException;

/**
 * The error catalogue for the documentation site: each code of Problem::CATALOGUE with its HTTP
 * status, the slug its type URL ends in, and the reviewed help in English and Spanish from
 * docs-site/errors/texts.json. A code without help, or help for a code that does not exist, stops it.
 */
final class ExportErrors extends Command
{
    protected $signature = 'platform:export-errors {--path=docs-site/static/errors.json}';

    protected $description = 'Write the API error catalogue, with its reviewed help, for the documentation site';

    public function handle(): int
    {
        try {
            $texts = json_decode((string) file_get_contents(base_path('docs-site/errors/texts.json')), true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $jsonException) {
            $this->error('docs-site/errors/texts.json is not valid JSON: '.$jsonException->getMessage());

            return self::FAILURE;
        }

        $texts = is_array($texts) ? $texts : [];
        $missing = array_diff(array_keys(Problem::CATALOGUE), array_keys($texts));
        $unknown = array_diff(array_keys($texts), array_keys(Problem::CATALOGUE));
        if ($missing !== [] || $unknown !== []) {
            $this->error('Help missing for: '.implode(', ', $missing).'. Help for unknown codes: '.implode(', ', $unknown).'.');

            return self::FAILURE;
        }

        $errors = [];
        foreach (Problem::CATALOGUE as $code => [$status, $title]) {
            $errors[] = ['code' => $code, 'slug' => str_replace('_', '-', $code), 'status' => $status, 'title' => $title, 'help' => $texts[$code] ?? []];
        }

        $path = base_path((string) $this->option('path'));
        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0755, true);
        }

        file_put_contents($path, json_encode($errors, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)."\n");
        $this->info(count($errors).' codes written to '.$this->option('path'));

        return self::SUCCESS;
    }
}
