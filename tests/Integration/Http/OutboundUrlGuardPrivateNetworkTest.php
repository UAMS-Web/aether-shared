<?php

declare(strict_types=1);

use Illuminate\Http\Client\Request;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use UAMSWeb\Aether\Shared\Http\OutboundUrlGuard;

// cspell:ignore fffa

/**
 * Behavior of the SSRF egress guard (src/Http/OutboundUrlGuard.php) for the private-network hosts a caller lists.
 *
 * The guard's behavior is split across five files by subject, so no one class
 * holds most of the suite's time (UAMS-Web/aether-shared#99):
 * OutboundUrlGuardIpLiteralTest (IP-literal hosts and schemes),
 * OutboundUrlGuardTest (resolved hosts, pinning and per-hop redirects),
 * OutboundUrlGuardPrivateNetworkTest (the listed private-network hosts),
 * OutboundUrlGuardAddressParsingTest (embedded, obfuscated and resolved
 * addresses) and OutboundUrlGuardFetchTest (fetch() and the HTTP client).
 *
 * Resolution is injected (OutboundUrlGuard::setResolver) so every case is
 * offline and deterministic: no real DNS, no real sockets.
 *
 * @command  vendor/bin/pest tests/Integration/Http/OutboundUrlGuardPrivateNetworkTest.php
 */
afterEach(function (): void {
    // Restore the real A + AAAA resolver and its lookups so injected state never leaks.
    OutboundUrlGuard::setResolver(null);
    OutboundUrlGuard::setDnsLookups(null, null);
});

// --- UAMS-Web/uams-statamic-archive#1768: private-network hosts, the link checker's intranet exception ----------------------
//
// `inside.uams.edu` resolves to a private address on the UAMS network. The guard admits a private
// address only for a host named EXACTLY in the list a caller passes, only in RFC1918 / ULA space,
// and judges every redirect hop by its own host. Every case below is offline: the resolver is
// injected, so none of it depends on the network the suite runs on.

/** A placeholder RFC1918 address standing in for the private address `inside.uams.edu` resolves to on-network (UAMS-Web/uams-statamic-archive#1768). It is not a measured value (UAMS-Web/uams-statamic-archive#2780). */
const OUG_INTRANET_IP = '10.1.2.3';

it('pins a listed host to its private-network address instead of refusing it', function (string $ip, string $entry): void {
    OutboundUrlGuard::setResolver(fn (string $host): array => [$ip]);

    expect(OutboundUrlGuard::resolveMapFor('https://inside.uams.edu/page', ['inside.uams.edu']))
        ->toBe([$entry]);
})->with([
    'rfc1918 10/8, the intranet placeholder' => [OUG_INTRANET_IP, 'inside.uams.edu:443:10.1.2.3'],
    'rfc1918 172.16/12 lower edge' => ['172.16.0.1', 'inside.uams.edu:443:172.16.0.1'],
    'rfc1918 172.16/12 upper edge' => ['172.31.255.254', 'inside.uams.edu:443:172.31.255.254'],
    'rfc1918 192.168/16' => ['192.168.1.10', 'inside.uams.edu:443:192.168.1.10'],
    'ipv6 ula fd00::/8' => ['fd00::1', 'inside.uams.edu:443:[fd00::1]'],
    'ipv6 ula fc00::/8' => ['fc00::1', 'inside.uams.edu:443:[fc00::1]'],
]);

it('refuses the same private-network host when the caller lists nothing', function (): void {
    // The control for the case above: the exception exists only where a caller passes a list.
    OutboundUrlGuard::setResolver(fn (string $host): array => [OUG_INTRANET_IP]);

    expect(fn (): array => OutboundUrlGuard::resolveMapFor('https://inside.uams.edu/page'))
        ->toThrow(RuntimeException::class, 'Refusing host that resolves to a non-public address');
});

it('still refuses a listed host resolving outside private-network space', function (string $ip): void {
    // A listed name whose DNS points at loopback or the metadata host gains nothing: the
    // exception is for private networks, not for every non-public address.
    OutboundUrlGuard::setResolver(fn (string $host): array => [$ip]);

    expect(fn (): array => OutboundUrlGuard::resolveMapFor('https://inside.uams.edu/page', ['inside.uams.edu']))
        ->toThrow(RuntimeException::class);
})->with([
    'loopback' => ['127.0.0.1'],
    'cloud metadata link-local' => ['169.254.169.254'],
    'cgnat 100.64/10' => ['100.64.1.1'],
    'benchmarking 198.18/15' => ['198.18.0.1'],
    'this-network 0.0.0.0' => ['0.0.0.0'],
    'ipv6 loopback' => ['::1'],
    'ipv6 link-local fe80' => ['fe80::1'],
    'ipv6 site-local fec0' => ['fec0::1'],
    'ipv6 v4-mapped rfc1918' => ['::ffff:10.1.2.3'],
    'ipv6 v4-mapped metadata' => ['::ffff:169.254.169.254'],
]);

it('refuses a listed host whose records mix a private-network and a loopback address', function (): void {
    OutboundUrlGuard::setResolver(fn (string $host): array => [OUG_INTRANET_IP, '127.0.0.1']);

    expect(fn (): array => OutboundUrlGuard::resolveMapFor('https://inside.uams.edu/page', ['inside.uams.edu']))
        ->toThrow(RuntimeException::class);
});

it('matches a listed host exactly, never by suffix, subdomain or parent', function (string $url): void {
    OutboundUrlGuard::setResolver(fn (string $host): array => [OUG_INTRANET_IP]);

    expect(fn (): array => OutboundUrlGuard::resolveMapFor($url, ['inside.uams.edu']))
        ->toThrow(RuntimeException::class);
})->with([
    'a subdomain' => ['https://evil.inside.uams.edu/'],
    'a longer label ending the same way' => ['https://notinside.uams.edu/'],
    'the parent domain' => ['https://uams.edu/'],
    'the listed name as a prefix of another domain' => ['https://inside.uams.edu.evil.example/'],
    'a sibling host' => ['https://outside.uams.edu/'],
]);

it('treats letter case and one trailing root dot as the same host', function (string $url, string $listed): void {
    OutboundUrlGuard::setResolver(fn (string $host): array => [OUG_INTRANET_IP]);

    expect(OutboundUrlGuard::resolveMapFor($url, [$listed]))->toHaveCount(1);
})->with([
    'upper-case url' => ['https://INSIDE.UAMS.EDU/', 'inside.uams.edu'],
    'upper-case entry' => ['https://inside.uams.edu/', 'Inside.UAMS.edu'],
    'root dot on the url' => ['https://inside.uams.edu./', 'inside.uams.edu'],
    'root dot on the entry' => ['https://inside.uams.edu/', 'inside.uams.edu.'],
    'whitespace around the entry' => ['https://inside.uams.edu/', '  inside.uams.edu '],
]);

it('never matches an IP literal, whichever side of the comparison it is on', function (): void {
    // Listing the address itself must not turn the exception into one for an address.
    expect(fn (): array => OutboundUrlGuard::resolveMapFor('http://'.OUG_INTRANET_IP.'/', [OUG_INTRANET_IP]))
        ->toThrow(RuntimeException::class);
    expect(fn (): array => OutboundUrlGuard::resolveMapFor('http://[fd00::1]/', ['fd00::1', '[fd00::1]']))
        ->toThrow(RuntimeException::class);

    // The obfuscated IPv4 forms curl parses as a literal are literals here too, so listing one
    // cannot smuggle an address past the "names only" rule.
    OutboundUrlGuard::setResolver(fn (string $host): array => ['10.0.0.1']);
    expect(fn (): array => OutboundUrlGuard::resolveMapFor('http://0x0a.0.0.1/', ['0x0a.0.0.1']))
        ->toThrow(RuntimeException::class);
    expect(fn (): array => OutboundUrlGuard::resolveMapFor('http://167772161/', ['167772161']))
        ->toThrow(RuntimeException::class);

    expect(OutboundUrlGuard::isListedHost(OUG_INTRANET_IP, [OUG_INTRANET_IP]))->toBeFalse()
        ->and(OutboundUrlGuard::isListedHost('0x0a.0.0.1', ['0x0a.0.0.1']))->toBeFalse()
        ->and(OutboundUrlGuard::isListedHost('[fd00::1]', ['fd00::1']))->toBeFalse()
        ->and(OutboundUrlGuard::isListedHost('inside.uams.edu', ['', ' ']))->toBeFalse()
        ->and(OutboundUrlGuard::isListedHost('', ['', ' ']))->toBeFalse()
        ->and(OutboundUrlGuard::isListedHost('.', ['.']))->toBeFalse()
        ->and(OutboundUrlGuard::isListedHost('inside.uams.edu', []))->toBeFalse()
        ->and(OutboundUrlGuard::isListedHost('inside.uams.edu', ['other.example', 'inside.uams.edu']))->toBeTrue();
});

it('leaves the pre-flight isAllowedUrl() check strict for a listed host', function (): void {
    // isAllowedUrl() takes no list, so no caller's pre-flight can be widened by the exception.
    OutboundUrlGuard::setResolver(fn (string $host): array => [OUG_INTRANET_IP]);

    expect(OutboundUrlGuard::isAllowedUrl('https://inside.uams.edu/'))->toBeFalse();
});

it('fetch() reaches a listed host, pinned to its private-network address', function (): void {
    OutboundUrlGuard::setResolver(fn (string $host): array => [OUG_INTRANET_IP]);
    Http::fake(['inside.uams.edu/*' => Http::response('intranet', 200)]);

    $response = OutboundUrlGuard::fetch('GET', 'https://inside.uams.edu/page', null, 5, ['inside.uams.edu']);

    expect($response->status())->toBe(200);

    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://inside.uams.edu/page');
    Http::assertSentCount(1);
});

it('fetch() without a list refuses a listed host before any request', function (): void {
    OutboundUrlGuard::setResolver(fn (string $host): array => [OUG_INTRANET_IP]);
    Http::fake();

    expect(fn (): Response => OutboundUrlGuard::fetch('GET', 'https://inside.uams.edu/page'))
        ->toThrow(RuntimeException::class);

    Http::assertNothingSent();
});

it('fetch() refuses a listed host redirecting to an UNlisted private host (per hop)', function (): void {
    // The listed host is reached; the hop it hands off to is judged by its own name.
    OutboundUrlGuard::setResolver(fn (string $host): array => $host === 'inside.uams.edu'
        ? [OUG_INTRANET_IP]
        : ['10.0.0.9']);

    Http::fake([
        'inside.uams.edu/*' => Http::response('', 302, ['Location' => 'http://payroll.internal/admin']),
        'payroll.internal/*' => Http::response('SHOULD-NOT-REACH', 200),
    ]);

    expect(fn (): Response => OutboundUrlGuard::fetch('GET', 'https://inside.uams.edu/start', null, 5, ['inside.uams.edu']))
        ->toThrow(RuntimeException::class, 'payroll.internal');

    Http::assertSentCount(1);
});

it('fetch() refuses a listed host redirecting to the metadata host (per hop)', function (): void {
    OutboundUrlGuard::setResolver(fn (string $host): array => [OUG_INTRANET_IP]);

    Http::fake([
        'inside.uams.edu/*' => Http::response('', 302, ['Location' => 'http://169.254.169.254/latest/meta-data/']),
        '*' => Http::response('SHOULD-NOT-REACH', 200),
    ]);

    expect(fn (): Response => OutboundUrlGuard::fetch('GET', 'https://inside.uams.edu/start', null, 5, ['inside.uams.edu']))
        ->toThrow(RuntimeException::class);

    Http::assertSentCount(1);
});

it('admits a listed host on its scheme default port only', function (string $url, bool $admitted): void {
    // Content could otherwise name any port on the intranet address and read back which ones
    // answer: the exception covers the web port a link to the host would actually use.
    OutboundUrlGuard::setResolver(fn (string $host): array => [OUG_INTRANET_IP]);

    $resolve = fn (): array => OutboundUrlGuard::resolveMapFor($url, ['inside.uams.edu']);

    if ($admitted) {
        expect($resolve())->toHaveCount(1);
    } else {
        expect($resolve)->toThrow(RuntimeException::class);
    }
})->with([
    'https implicit' => ['https://inside.uams.edu/', true],
    'https explicit 443' => ['https://inside.uams.edu:443/', true],
    'http implicit' => ['http://inside.uams.edu/', true],
    'http explicit 80' => ['http://inside.uams.edu:80/', true],
    'https on 80' => ['https://inside.uams.edu:80/', false],
    'http on 443' => ['http://inside.uams.edu:443/', false],
    'redis port' => ['http://inside.uams.edu:6379/', false],
    'ssh port' => ['https://inside.uams.edu:22/', false],
    'alternate web port' => ['https://inside.uams.edu:8443/', false],
]);

it('strips one trailing root dot and no more', function (): void {
    expect(OutboundUrlGuard::isListedHost('inside.uams.edu..', ['inside.uams.edu']))->toBeFalse()
        ->and(OutboundUrlGuard::isListedHost('inside.uams.edu', ['inside.uams.edu..']))->toBeFalse()
        ->and(OutboundUrlGuard::isListedHost('inside.uams.edu.', ['inside.uams.edu']))->toBeTrue();
});

it('cannot be subclassed to reach the exception by another name', function (): void {
    expect(new ReflectionClass(OutboundUrlGuard::class)->isFinal())->toBeTrue();
});

it('refuses a URL with no host, and reads the scheme in any case', function (string $url, bool $allowed): void {
    expect(OutboundUrlGuard::isAllowedUrl($url))->toBe($allowed);
})->with([
    // parse_url() reads these as an http URL with only a path
    'no host' => ['http:/feed', false],
    'no slashes' => ['http:feed', false],
    // parse_url() cannot read this at all
    'unparseable' => ['http:///feed', false],
    'upper-case scheme' => ['HTTPS://8.8.8.8/', true],
]);

it('refuses to build a pin for a non-http(s) URL or one with no host', function (string $url, string $message): void {
    expect(fn (): array => OutboundUrlGuard::resolveMapFor($url))->toThrow(RuntimeException::class, $message);
})->with([
    'another scheme' => ['ftp://files.example/feed', 'Refusing non-http(s) URL: ftp://files.example/feed'],
    'no host' => ['http:/feed', 'Refusing URL with no host: http:/feed'],
]);

it('refuses a listed host whose resolver answers with something that is not an address', function (): void {
    OutboundUrlGuard::setResolver(fn (string $host): array => ['not-an-address']);

    expect(fn (): array => OutboundUrlGuard::resolveMapFor('http://inside.uams.edu/', ['inside.uams.edu']))
        ->toThrow(RuntimeException::class, 'Refusing host that resolves to a non-public address: inside.uams.edu');
});
