<?php

declare(strict_types=1);

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use UAMSWeb\Aether\Shared\Http\OutboundUrlGuard;

// cspell:ignore fffa

/**
 * Behavior of the SSRF egress guard (src/Http/OutboundUrlGuard.php).
 *
 * The guard closes two DNS-name bypasses (UAMS-Web/uams-statamic-archive#1013) on top of the IP-literal
 * allow/deny logic introduced in UAMS-Web/uams-statamic-archive#931:
 *   - F1 (IPv6 AAAA-only): resolution covers BOTH A and AAAA, so a name with
 *     only an internal AAAA record is refused, not treated as "unresolvable".
 *   - F2 (DNS rebinding / TOCTOU): the connection is pinned via CURLOPT_RESOLVE
 *     to the exact vetted IP, so the address the guard validated is the address
 *     curl connects to. Redirects are followed manually so every hop is
 *     re-resolved, re-validated, and re-pinned to its own connected IP.
 *
 * Resolution is injected (OutboundUrlGuard::setResolver) so every case is
 * offline and deterministic — no real DNS, no real sockets.
 *
 * The rest of the guard's behavior is in OutboundUrlGuardIpLiteralTest,
 * OutboundUrlGuardPrivateNetworkTest, OutboundUrlGuardAddressParsingTest and
 * OutboundUrlGuardFetchTest, split by subject so no one class holds most of
 * the suite's time (UAMS-Web/aether-shared#99).
 *
 * @command  vendor/bin/pest tests/Integration/Http/OutboundUrlGuardTest.php
 */
afterEach(function (): void {
    // Restore the real A + AAAA resolver and its lookups so injected state never leaks.
    OutboundUrlGuard::setResolver(null);
    OutboundUrlGuard::setDnsLookups(null, null);
});

it('refuses an AAAA-only internal host before any request (F1)', function (string $aaaa): void {
    // A name that resolves only to an internal IPv6 address must be refused both
    // by the pre-flight check and by the connecting code — gethostbynamel (A-only)
    // would have seen [] and wrongly allowed it.
    OutboundUrlGuard::setResolver(fn (string $host): array => [$aaaa]);

    expect(OutboundUrlGuard::isAllowedUrl('http://aaaa-only.internal/'))->toBeFalse();
    expect(fn (): array => OutboundUrlGuard::resolveMapFor('http://aaaa-only.internal/'))
        ->toThrow(RuntimeException::class);
})->with([
    'ula fd00' => ['fd00::1'],
    'link-local fe80' => ['fe80::1'],
    'loopback ::1' => ['::1'],
    'site-local fec0' => ['fec0::dead'],
]);

it('pins the connection to the exact vetted IP (F2: validated == connected)', function (string $url, string $ip, string $expectedEntry): void {
    // The CURLOPT_RESOLVE map curl uses to bypass its own connect-time DNS is
    // built solely from the address the guard classified as public, so the
    // address validated is provably the address connected to.
    OutboundUrlGuard::setResolver(fn (string $host): array => [$ip]);

    expect(OutboundUrlGuard::resolveMapFor($url))->toBe([$expectedEntry]);
})->with([
    'public A, default http port' => ['http://example.com/feed', '93.184.216.34', 'example.com:80:93.184.216.34'],
    'public A, default https port' => ['https://example.com/doc.pdf', '93.184.216.34', 'example.com:443:93.184.216.34'],
    'public A, explicit port' => ['http://example.com:8080/feed', '93.184.216.34', 'example.com:8080:93.184.216.34'],
    'public AAAA (addr bracketed for curl)' => ['http://ipv6.example.com/', '2606:2800:220:1:248:1893:25c8:1946', 'ipv6.example.com:80:[2606:2800:220:1:248:1893:25c8:1946]'],
]);

it('refuses a rebinding host that mixes a public and an internal address (F2)', function (): void {
    // A low-TTL attacker resolver returning BOTH a public and an internal record
    // must not let the internal one slip through: any non-public address makes
    // the whole host unsafe.
    OutboundUrlGuard::setResolver(fn (string $host): array => ['93.184.216.34', '127.0.0.1']);

    expect(fn (): array => OutboundUrlGuard::resolveMapFor('http://rebind.example/'))
        ->toThrow(RuntimeException::class);
});

it('allows a genuinely unresolvable host unpinned but refuses one resolving to a non-public address', function (): void {
    // A genuinely unresolvable name has no address to pivot to, so the connecting
    // code allows it unpinned (curl's own lookup simply fails to connect) — this
    // matches isAllowedUrl()'s pre-flight and keeps reserved/test domains working.
    OutboundUrlGuard::setResolver(fn (string $host): array => []);
    expect(OutboundUrlGuard::isAllowedUrl('http://nonexistent.invalid./'))->toBeTrue();
    expect(OutboundUrlGuard::resolveMapFor('http://nonexistent.invalid./'))->toBe([]);

    // A host that DOES resolve but to a non-public address (an internal-only host,
    // incl. AAAA-only internal, or a rebinding resolver mixing public + internal)
    // is refused by the connecting code — closing F1/F2.
    OutboundUrlGuard::setResolver(fn (string $host): array => ['10.0.0.5']);
    expect(fn (): array => OutboundUrlGuard::resolveMapFor('http://rebind.example/'))
        ->toThrow(RuntimeException::class);
});

it('emits no pin for a public IP-literal host (curl connects to the validated literal)', function (): void {
    // curl performs no name lookup for a literal, so no CURLOPT_RESOLVE entry is
    // needed — but the literal is still validated, so an internal literal throws.
    expect(OutboundUrlGuard::resolveMapFor('http://93.184.216.34/file'))->toBe([]);
    expect(OutboundUrlGuard::resolveMapFor('http://[2606:2800:220:1:248:1893:25c8:1946]/file'))->toBe([]);
    expect(fn (): array => OutboundUrlGuard::resolveMapFor('http://127.0.0.1/file'))
        ->toThrow(RuntimeException::class);
    expect(fn (): array => OutboundUrlGuard::resolveMapFor('http://[::1]/file'))
        ->toThrow(RuntimeException::class);
});

it('fetch() follows a public→public redirect, re-pinning each hop', function (): void {
    OutboundUrlGuard::setResolver(fn (string $host): array => ['93.184.216.34']);

    Http::fake([
        'first.example/*' => Http::response('', 302, ['Location' => 'http://second.example/final']),
        'second.example/*' => Http::response('final-body', 200),
    ]);

    $response = OutboundUrlGuard::fetch('GET', 'http://first.example/start');

    expect($response->status())->toBe(200);
    expect($response->body())->toBe('final-body');

    // Both hops were sent (redirect followed manually).
    Http::assertSentCount(2);
});

it('fetch() blocks a redirect hop to an internal host against the connected IP (F1/F2 on hops)', function (): void {
    // The first host is public; the redirect target re-resolves to loopback. The
    // hop is refused by re-resolving + re-pinning, never by trusting the name.
    OutboundUrlGuard::setResolver(
        fn (string $host): array => $host === 'pub.example' ? ['93.184.216.34'] : ['127.0.0.1']
    );

    Http::fake([
        'pub.example/*' => Http::response('', 302, ['Location' => 'http://evil.internal/secret']),
        'evil.internal/*' => Http::response('SHOULD-NOT-REACH', 200),
    ]);

    expect(fn (): Response => OutboundUrlGuard::fetch('GET', 'http://pub.example/start'))
        ->toThrow(RuntimeException::class);

    // Only the public first hop was sent; the internal hop was refused before connect.
    Http::assertSentCount(1);
});

it('fetch() refuses an AAAA-only internal host before any request (F1)', function (): void {
    OutboundUrlGuard::setResolver(fn (string $host): array => ['fd00::1']);

    Http::fake();

    expect(fn (): Response => OutboundUrlGuard::fetch('GET', 'http://aaaa-only.internal/'))
        ->toThrow(RuntimeException::class);

    Http::assertNothingSent();
});

it('fetch() returns a public host response with no redirect', function (): void {
    OutboundUrlGuard::setResolver(fn (string $host): array => ['93.184.216.34']);

    Http::fake(['*' => Http::response('ok', 200)]);

    $response = OutboundUrlGuard::fetch('GET', 'http://public.example/feed');

    expect($response->status())->toBe(200);
    expect($response->body())->toBe('ok');
    Http::assertSentCount(1);
});

it('wires the vetted IP into the CURLOPT_RESOLVE pin handed to curl (F5/F13)', function (): void {
    // The pin map is wired into curl as exactly [CURLOPT_RESOLVE => <map>]. This
    // is the security-critical line that makes curl connect to the validated
    // address; deleting/mutating it must turn this assertion red (it was a
    // mutation survivor — the pin was untested end to end).
    OutboundUrlGuard::setResolver(fn (string $host): array => ['93.184.216.34']);

    expect(OutboundUrlGuard::pinnedCurlOptions('http://example.com/feed'))
        ->toBe([CURLOPT_RESOLVE => ['example.com:80:93.184.216.34']]);

    // Multiple vetted public IPs all land in the pin so curl may try each.
    OutboundUrlGuard::setResolver(fn (string $host): array => ['93.184.216.34', '8.8.8.8']);

    expect(OutboundUrlGuard::pinnedCurlOptions('https://example.com/doc'))
        ->toBe([CURLOPT_RESOLVE => [
            'example.com:443:93.184.216.34',
            'example.com:443:8.8.8.8',
        ]]);

    // An internal address still throws through the pin builder (no map leaks).
    OutboundUrlGuard::setResolver(fn (string $host): array => ['10.0.0.5']);

    expect(fn (): array => OutboundUrlGuard::pinnedCurlOptions('http://internal.example/'))
        ->toThrow(RuntimeException::class);
});

it('fetch() re-pins each redirect hop to its OWN vetted IP (per-hop pin, F5/F13)', function (): void {
    // Each hop must be pinned to the IP of THAT hop's host, not the first hop's.
    // A resolver spy returns a distinct IP per host and records what it resolved,
    // and the pin for each hop is rebuilt from the redirect target's URL — so a
    // mutant that pins every hop to the first host's IP (or skips re-pinning the
    // second hop) is caught.
    $resolved = [];

    OutboundUrlGuard::setResolver(function (string $host) use (&$resolved): array {
        $resolved[] = $host;

        return match ($host) {
            'first.example' => ['93.184.216.34'],
            'second.example' => ['8.8.8.8'],
            default => [],
        };
    });

    // Each hop's pin is built from its own host:ip — proven directly.
    expect(OutboundUrlGuard::pinnedCurlOptions('http://first.example/start'))
        ->toBe([CURLOPT_RESOLVE => ['first.example:80:93.184.216.34']]);
    expect(OutboundUrlGuard::pinnedCurlOptions('http://second.example/final'))
        ->toBe([CURLOPT_RESOLVE => ['second.example:80:8.8.8.8']]);

    // Reset the spy so it records only what fetch() resolves, not the pre-checks.
    $resolved = [];

    Http::fake([
        'first.example/*' => Http::response('', 302, ['Location' => 'http://second.example/final']),
        'second.example/*' => Http::response('final-body', 200),
    ]);

    $response = OutboundUrlGuard::fetch('GET', 'http://first.example/start');

    expect($response->status())->toBe(200);
    expect($response->body())->toBe('final-body');

    // Both hops were resolved (and therefore re-pinned), in order.
    expect($resolved)->toBe(['first.example', 'second.example']);
    Http::assertSentCount(2);
});

it('classifies an obfuscated IPv4 literal host by its real address (F6)', function (string $url, bool $allowed): void {
    // Decimal / hex / octal / short IPv4 literals are not recognized by
    // FILTER_VALIDATE_IP and would otherwise reach DNS and be re-parsed by curl
    // as the underlying IPv4. They are normalized and classified up front.
    //
    // The resolver is injected to return a PUBLIC IP for ANYTHING it is asked, so
    // this test is offline AND proves the normalizer — not DNS — decides the
    // verdict: if normalization were skipped, every obfuscated host would fall to
    // this public resolver and be ALLOWED, flipping the refused cases (a mutant
    // that drops normalization is therefore killed, not silently survived).
    OutboundUrlGuard::setResolver(fn (string $host): array => ['93.184.216.34']);

    expect(OutboundUrlGuard::isAllowedUrl($url))->toBe($allowed);
})->with([
    'decimal loopback refused' => ['http://2130706433/', false],
    'hex loopback refused' => ['http://0x7f.0.0.1/', false],
    'octal loopback refused' => ['http://0177.0.0.1/', false],
    'short loopback refused' => ['http://127.1/', false],
    'decimal rfc1918 refused' => ['http://167772165/', false],
    'zero host refused' => ['http://0/', false],
    'decimal public allowed' => ['http://134744072/', true],   // 8.8.8.8
    'hex public allowed' => ['http://0x8.8.8.8/', true],        // 8.8.8.8
]);

it('leaves a real hostname (non-numeric label) to DNS resolution, never misread as IPv4 (F6)', function (): void {
    // A normal hostname must NOT be normalized as an obfuscated literal; the
    // injected resolver still fires for it.
    OutboundUrlGuard::setResolver(fn (string $host): array => ['93.184.216.34']);

    expect(OutboundUrlGuard::isAllowedUrl('http://feeds.example.com/rss'))->toBeTrue();
    expect(OutboundUrlGuard::resolveMapFor('http://feeds.example.com/rss'))
        ->toBe(['feeds.example.com:80:93.184.216.34']);
});

it('classifies an embedded-v4 IPv6 reached via an AAAA record, not just a literal (F2/F8)', function (string $aaaa, bool $allowed): void {
    // The embedded-v4 extraction must also protect a DNS name whose AAAA record
    // is an internal-v4-embedding IPv6 (rebinding via a crafted AAAA), and must
    // NOT over-block a public-v4-embedding AAAA.
    OutboundUrlGuard::setResolver(fn (string $host): array => [$aaaa]);

    expect(OutboundUrlGuard::isAllowedUrl('http://aaaa.example/'))->toBe($allowed);
})->with([
    'v4-mapped loopback AAAA refused' => ['::ffff:127.0.0.1', false],
    'nat64 metadata AAAA refused' => ['64:ff9b::a9fe:a9fe', false],
    'local-use nat64 loopback AAAA refused' => ['64:ff9b:1::7f00:1', false],
    'local-use nat64 rfc1918 AAAA refused' => ['64:ff9b:1:a00:0:500::', false],
    '6to4 rfc1918 AAAA refused' => ['2002:c0a8:101::', false],
    'teredo rfc1918-client AAAA refused' => ['2001:0:808:808::f5ff:fffe', false],
    'v4-mapped public AAAA allowed' => ['::ffff:8.8.8.8', true],
]);
