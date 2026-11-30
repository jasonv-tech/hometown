<?php

declare(strict_types=1);

namespace Tests\Feature\Docs;

use App\Services\Platform\WebhookSigner;
use Symfony\Component\Process\Process;
use Tests\TestCase;

/**
 * The signature checks the webhooks guide publishes in Node.js, Python and PHP accept a delivery signed
 * by Hometown and refuse an altered body, a stale timestamp and another secret, and both languages of
 * the guide carry the same code.
 */
final class WebhookGuideSnippetsVerifyTest extends TestCase
{
    private const string SECRET = 'hwsec_9f2c0d1e2f3a4b5c6d7e8f90a1b2c3d4e5f6a7b8c9d0e1f2';

    public function test_the_guide_carries_the_same_code_in_both_languages(): void
    {
        foreach (['js title="Node.js"', 'python title="Python"', 'php title="PHP"'] as $fence) {
            $this->assertSame($this->snippet('docs-site/docs/webhooks.md', $fence), $this->snippet('docs-site/i18n/es/docusaurus-plugin-content-docs/current/webhooks.md', $fence), $fence);
        }
    }

    public function test_the_php_snippet_checks_a_real_signature(): void
    {
        // The guide's function, renamed so a second run of this test can define it again.
        $verify = eval(str_replace('function verifyHometownSignature(', 'return static function (', $this->snippet('docs-site/docs/webhooks.md', 'php title="PHP"')).';');
        $this->assertIsCallable($verify);

        foreach ($this->cases() as $name => [$body, $header, $secret, $expected]) {
            $this->assertSame($expected, $verify($body, $header, $secret), $name);
        }
    }

    public function test_the_node_snippet_checks_a_real_signature(): void
    {
        $code = $this->snippet('docs-site/docs/webhooks.md', 'js title="Node.js"')
            ."\nconst cases = JSON.parse(process.argv[1]);\nconsole.log(JSON.stringify(cases.map(([b, h, s]) => verifyHometownSignature(b, h, s))));\n";

        $this->assertSame($this->expected(), $this->execute(['node', '--input-type=module', '-e', $code, json_encode(array_values($this->cases()), JSON_THROW_ON_ERROR)]));
    }

    public function test_the_python_snippet_checks_a_real_signature(): void
    {
        $code = $this->snippet('docs-site/docs/webhooks.md', 'python title="Python"')
            ."\nimport json, sys\nprint(json.dumps([verify_hometown_signature(b.encode(), h, s) for b, h, s, _ in json.loads(sys.argv[1])]).replace(' ', ''))\n";

        $this->assertSame($this->expected(), $this->execute(['python3', '-I', '-c', $code, json_encode(array_values($this->cases()), JSON_THROW_ON_ERROR)]));
    }

    /** @return array<string, array{string, string, string, bool}> body, header, secret, whether it passes */
    private function cases(): array
    {
        $signer = new WebhookSigner;
        $body = '{"id":"evt_1","object":"event","type":"webhook.test","data":{"object":{"name":"Señor Fence"}}}';
        $now = time();
        $header = $signer->header($body, [self::SECRET, 'hwsec_previous'], $now);

        return [
            'signed now' => [$body, $header, self::SECRET, true],
            'the previous secret during a rotation' => [$body, $header, 'hwsec_previous', true],
            'an altered body' => [$body.' ', $header, self::SECRET, false],
            'another secret' => [$body, $header, 'hwsec_other', false],
            'six minutes old' => [$body, $signer->header($body, [self::SECRET], $now - 360), self::SECRET, false],
            'no timestamp' => [$body, 'v1='.$signer->sign(self::SECRET, $now, $body), self::SECRET, false],
            'an empty header' => [$body, '', self::SECRET, false],
            'a superscript digit in t' => [$body, "t=\u{00B2},v1=".$signer->sign(self::SECRET, $now, $body), self::SECRET, false],
        ];
    }

    private function expected(): string
    {
        return json_encode(array_column(array_values($this->cases()), 3), JSON_THROW_ON_ERROR);
    }

    /** @param list<string> $command */
    private function execute(array $command): string
    {
        $process = new Process($command, base_path());
        $process->run();
        $this->assertTrue($process->isSuccessful(), $process->getErrorOutput());

        return trim($process->getOutput());
    }

    private function snippet(string $file, string $fence): string
    {
        $markdown = (string) file_get_contents(base_path($file));
        $this->assertSame(1, preg_match('/```'.preg_quote($fence, '/').'\n(.*?)\n```/s', $markdown, $match), "{$file} has a {$fence} block");

        return $match[1];
    }
}
