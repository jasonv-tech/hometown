<?php

declare(strict_types=1);

namespace App\Console\Commands\Ops;

use App\Support\Typed;
use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Symfony\Component\Process\Process;

/**
 * Proves that retired API keys are dead by asking the provider that issued each one. A key that left the repository
 * stays compromised until its provider refuses it. More in docs/internal/audit/VerifyRevokedSecrets.md.
 */
final class VerifyRevokedSecrets extends Command
{
    private const string REVOKED = 'revocada';

    private const string LIVE = 'VIVA';

    private const string NO_ANSWER = 'sin respuesta';

    private const string UNKNOWN = 'formato desconocido';

    /** Anything shaped like an OpenAI, DeepSeek or Google key inside a diff. */
    private const string CANDIDATE = '/(?<![A-Za-z0-9_-])(sk-[A-Za-z0-9_-]{20,}|AIza[0-9A-Za-z_-]{35})/';

    protected $signature = 'secrets:verify-revoked
        {--file= : A file outside git with one retired key per line (# starts a comment)}
        {--from-history : Take the keys from .env files anywhere in the git history}
        {--repo= : Repository that --from-history reads (defaults to this application)}
        {--output= : Evidence file (defaults to docs/runbooks/evidencia/<date>-llaves-revocadas.md)}';

    protected $description = 'Ask each provider whether the retired API keys are rejected, and write the evidence';

    public function handle(): int
    {
        $fromHistory = (bool) $this->option('from-history');
        $file = $this->option('file');

        if (! $fromHistory && ! is_string($file)) {
            $this->error('Pass --file=<path outside git> or --from-history.');

            return self::FAILURE;
        }

        $keys = $fromHistory ? $this->keysFromHistory() : $this->keysFromFile((string) $file);
        if ($keys === null) {
            return self::FAILURE;
        }

        if ($keys === []) {
            $this->error('No keys to verify.');

            return self::FAILURE;
        }

        $rows = array_map($this->verify(...), $keys);
        $passed = array_filter($rows, fn (array $row): bool => $row['verdict'] !== self::REVOKED) === [];

        $output = Typed::filled($this->option('output')) ?? base_path('docs/runbooks/evidencia/'.now()->format('Y-m-d').'-llaves-revocadas.md');
        $this->writeEvidence($output, $fromHistory ? 'historial de git, archivos .env*' : 'archivo fuera de git', $rows, $passed);

        $this->table(
            ['Provider', 'Prefix', 'Fingerprint', 'HTTP', 'Result'],
            array_map(fn (array $row): array => [$row['provider'], $row['prefix'], $row['fingerprint'], $row['status'] ?? '-', $row['verdict']], $rows),
        );
        $this->line("Evidence written to {$output}");

        if (! $passed) {
            $this->error('At least one key is still accepted, did not get an answer, or could not be classified.');

            return self::FAILURE;
        }

        $this->info('Every key was rejected by its provider.');

        return self::SUCCESS;
    }

    /**
     * @return array{provider: string, prefix: string, fingerprint: string, status: ?int, verdict: string}
     */
    private function verify(string $key): array
    {
        $provider = match (true) {
            (bool) preg_match('/^sk-[0-9a-f]{32}$/', $key) => 'DeepSeek',
            (bool) preg_match('/^sk-(proj-|svcacct-|admin-)?[A-Za-z0-9_-]{32,}$/', $key) => 'OpenAI',
            (bool) preg_match('/^AIza[0-9A-Za-z_-]{35}$/', $key) => 'Google',
            default => null,
        };

        [$status, $verdict] = match ($provider) {
            'DeepSeek' => $this->bearerCheck('https://api.deepseek.com/models', $key),
            'OpenAI' => $this->bearerCheck('https://api.openai.com/v1/models', $key),
            'Google' => $this->googleCheck($key),
            default => [null, self::UNKNOWN],
        };

        return [
            'provider' => $provider ?? 'desconocido',
            'prefix' => mb_substr($key, 0, 8),
            'fingerprint' => substr(hash('sha256', $key), 0, 12),
            'status' => $status,
            'verdict' => $verdict,
        ];
    }

    /** @return array{0: ?int, 1: string} */
    private function bearerCheck(string $url, string $key): array
    {
        $response = $this->send(fn (): Response => Http::withToken($key)->acceptJson()->timeout(15)->get($url));
        if (! $response instanceof Response) {
            return [null, self::NO_ANSWER];
        }

        return [$response->status(), match (true) {
            $response->status() === 401 => self::REVOKED,
            $response->successful() => self::LIVE,
            default => self::NO_ANSWER,
        }];
    }

    /**
     * Google answers an invalid key with HTTP 200 and REQUEST_DENIED. A key that is
     * only restricted answers REQUEST_DENIED too, but it still exists, so it does
     * not count as revoked.
     *
     * @return array{0: ?int, 1: string}
     */
    private function googleCheck(string $key): array
    {
        $response = $this->send(fn (): Response => Http::acceptJson()->timeout(15)
            ->get('https://maps.googleapis.com/maps/api/geocode/json', ['address' => 'Biloxi, MS 39531', 'key' => $key]));
        if (! $response instanceof Response) {
            return [null, self::NO_ANSWER];
        }

        $status = Typed::string($response->json('status', ''));
        $message = strtolower(Typed::string($response->json('error_message', '')));
        $invalid = str_contains($message, 'invalid') || str_contains($message, 'expired') || str_contains($message, 'deleted');

        return [$response->status(), match (true) {
            $status === 'REQUEST_DENIED' && $invalid => self::REVOKED,
            in_array($status, ['OK', 'ZERO_RESULTS', 'REQUEST_DENIED'], true) => self::LIVE,
            default => self::NO_ANSWER,
        }];
    }

    /** @param  callable(): Response  $request */
    private function send(callable $request): ?Response
    {
        try {
            return $request();
        } catch (ConnectionException) {
            return null;
        }
    }

    /** @return list<string>|null */
    private function keysFromFile(string $path): ?array
    {
        if (! is_file($path) || ! is_readable($path)) {
            $this->error("Cannot read {$path}.");

            return null;
        }

        $keys = [];
        foreach (str((string) file_get_contents($path))->split('/\R/')->all() as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }

            // A line copied from an .env file ("NAME=value") works too.
            if (preg_match('/^[A-Z0-9_]+=(.*)$/', $line, $match) === 1) {
                $line = trim($match[1], " \t\"'");
            }

            $keys[] = $line;
        }

        return array_values(array_unique($keys));
    }

    /** @return list<string>|null */
    private function keysFromHistory(): ?array
    {
        $repo = Typed::filled($this->option('repo')) ?? base_path();
        $git = new Process(['git', 'log', '--all', '-p', '--no-color', '--no-ext-diff', '--format=', '--', '.env*', ':(glob)**/.env*'], $repo);
        $git->setTimeout(300);
        $git->run();

        if (! $git->isSuccessful()) {
            $this->error('git log failed: '.trim($git->getErrorOutput()));

            return null;
        }

        preg_match_all(self::CANDIDATE, $git->getOutput(), $matches);

        return array_values(array_unique($matches[1]));
    }

    /**
     * @param  list<array{provider: string, prefix: string, fingerprint: string, status: ?int, verdict: string}>  $rows
     */
    private function writeEvidence(string $path, string $source, array $rows, bool $passed): void
    {
        $lines = [
            '# Llaves retiradas: respuesta de cada proveedor',
            '',
            '- Fecha (UTC): '.now('UTC')->format('Y-m-d H:i:s'),
            '- Origen de las llaves: '.$source,
            '- HEAD: `'.$this->head().'`',
            '- Comando: `php artisan secrets:verify-revoked`',
            '',
            '| Proveedor | Prefijo | Huella sha256 | HTTP | Resultado |',
            '|---|---|---|---|---|',
        ];
        foreach ($rows as $row) {
            $lines[] = sprintf('| %s | `%s` | `%s` | %s | %s |', $row['provider'], $row['prefix'], $row['fingerprint'], $row['status'] ?? 'sin código', $row['verdict']);
        }

        $lines[] = '';
        $lines[] = $passed
            ? 'Resultado: cada proveedor rechazó todas las llaves.'
            : 'Resultado: al menos una llave sigue aceptada, no obtuvo respuesta o no se pudo clasificar.';

        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0755, true);
        }

        file_put_contents($path, implode("\n", $lines)."\n");
    }

    private function head(): string
    {
        $git = new Process(['git', 'rev-parse', '--short', 'HEAD'], base_path());
        $git->run();

        return $git->isSuccessful() ? trim($git->getOutput()) : 'desconocido';
    }
}
