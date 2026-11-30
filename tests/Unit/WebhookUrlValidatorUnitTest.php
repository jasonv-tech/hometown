<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Contracts\Services\HostResolverContract;
use App\Domain\Platform\WebhookUrlRejected;
use App\Services\Platform\WebhookUrlValidator;
use Iterator;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\FakeHostResolver;
use Tests\TestCase;

/** Every address a host resolves to must be public; local names, low ports, credentials and fragments are refused. */
final class WebhookUrlValidatorUnitTest extends TestCase
{
    /** @return Iterator<string, array{string}> */
    public static function notPublic(): Iterator
    {
        foreach (['127.0.0.1', '10.0.0.1', '172.16.0.1', '192.168.1.1', '169.254.169.254', '100.64.0.1', '0.0.0.0', '192.0.0.8', '198.18.0.1', '224.0.0.1', '255.255.255.255',
            '::1', '::', 'fc00::1', 'fd12:3456::1', 'fe80::1', '::ffff:10.0.0.1', '::ffff:93.184.216.34', '64:ff9b::a00:1', '2002:a00:1::1', '2001::1', '2001:db8::1', 'ff02::1', 'not-an-ip'] as $address) {
            yield $address => [$address];
        }
    }

    #[DataProvider('notPublic')]
    public function test_an_address_that_is_not_public(string $address): void
    {
        $this->assertFalse($this->validator()->isPublic($address));
    }

    public function test_public_addresses_and_the_own_egress_address(): void
    {
        $validator = $this->validator();
        $this->assertTrue($validator->isPublic('93.184.216.34'));
        $this->assertTrue($validator->isPublic('2606:2800:220:1:248:1893:25c8:1946'));

        config(['platform.webhooks.egress_ip' => '93.184.216.34']);
        $this->assertFalse($validator->isPublic('93.184.216.34'), 'Hometown never delivers to itself');
        $this->assertTrue($validator->isPublic('93.184.216.35'));
    }

    public function test_the_target_is_pinned_to_the_first_address_and_keeps_its_port(): void
    {
        $target = $this->validator(['hooks.example.com' => ['93.184.216.34', '93.184.216.35']])->check('https://hooks.example.com:8443/in?x=1');

        $this->assertSame(['hooks.example.com', 8443, '93.184.216.34', 'hooks.example.com:8443:93.184.216.34'], [$target->host, $target->port, $target->address, $target->curlResolve()]);
        $this->assertSame('https://hooks.example.com:8443/in?x=1', $target->url);
        $this->assertSame('[2606:2800::1]:443:[2606:2800::1]', $this->validator()->check('https://[2606:2800::1]/in')->curlResolve());
        $this->assertSame(443, $this->validator(['hooks.example.com' => ['93.184.216.34']])->check('https://HOOKS.example.com/')->port);
    }

    /** @return Iterator<string, array{string, string}> */
    public static function refused(): Iterator
    {
        yield 'not a URL' => ['hooks', 'The URL is not a full address like https://example.com/hooks.'];
        yield 'ftp' => ['ftp://hooks.example.com/x', 'The URL must use HTTPS.'];
        yield 'user only' => ['https://user@hooks.example.com/x', 'The URL must not carry a user name or password. Verify deliveries with the signature instead.'];
        yield 'fragment' => ['https://hooks.example.com/x#frag', 'The URL must not have a fragment (#).'];
        yield 'port 80' => ['https://hooks.example.com:80/x', 'The URL must use port 443 or a port from 1024 to 65535, not 80.'];
        yield 'port 1023' => ['https://hooks.example.com:1023/x', 'The URL must use port 443 or a port from 1024 to 65535, not 1023.'];
        yield '.local' => ['https://printer.local/x', 'printer.local is a local name. Use a host that resolves to a public address.'];
        yield '.internal' => ['https://metadata.google.internal/x', 'metadata.google.internal is a local name. Use a host that resolves to a public address.'];
        yield 'sub.localhost' => ['https://a.localhost/x', 'a.localhost is a local name. Use a host that resolves to a public address.'];
        yield '.home.arpa' => ['https://nas.home.arpa/x', 'nas.home.arpa is a local name. Use a host that resolves to a public address.'];
    }

    #[DataProvider('refused')]
    public function test_the_url_is_refused(string $url, string $message): void
    {
        $this->expectException(WebhookUrlRejected::class);
        $this->expectExceptionMessage($message);

        $this->validator(['hooks.example.com' => ['93.184.216.34']])->check($url);
    }

    public function test_port_1024_and_a_name_ending_like_a_local_one_are_allowed(): void
    {
        $validator = $this->validator(['hooks.example.com' => ['93.184.216.34'], 'mylocal.example.com' => ['93.184.216.34']]);

        $this->assertSame(1024, $validator->check('https://hooks.example.com:1024/x')->port);
        $this->assertSame('mylocal.example.com', $validator->check('https://mylocal.example.com/x')->host);
    }

    public function test_the_local_walk_may_use_a_receiver_on_this_machine_and_production_never(): void
    {
        $this->assertFalse($this->accepts('http://127.0.0.1:9100/hook'), 'off by default');

        config(['platform.webhooks.allow_loopback' => true]);
        $target = $this->validator()->check('http://127.0.0.1:9100/hook');
        $this->assertSame(['http://127.0.0.1:9100/hook', '127.0.0.1', 9100, '127.0.0.1'], [$target->url, $target->host, $target->port, $target->address]);
        $this->assertSame(80, $this->validator()->check('http://localhost/hook')->port);
        $this->assertSame(['::1', 443], [$this->validator()->check('https://[::1]/hook')->address, $this->validator()->check('https://[::1]/hook')->port]);
        $this->assertFalse($this->accepts('https://10.0.0.1/hook'), 'loopback only, not every private address');

        $this->app->detectEnvironment(static fn (): string => 'production');
        $this->assertFalse($this->accepts('http://127.0.0.1:9100/hook'), 'never in production');
    }

    private function accepts(string $url): bool
    {
        try {
            $this->validator()->check($url);

            return true;
        } catch (WebhookUrlRejected) {
            return false;
        }
    }

    /** @param array<string, list<string>> $hosts */
    private function validator(array $hosts = []): WebhookUrlValidator
    {
        $this->app->instance(HostResolverContract::class, new FakeHostResolver($hosts));

        return resolve(WebhookUrlValidator::class);
    }
}
