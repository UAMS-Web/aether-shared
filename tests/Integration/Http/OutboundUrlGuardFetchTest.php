<?php

declare(strict_types=1);

use Illuminate\Http\Client\Request;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use UAMSWeb\Aether\Shared\Http\OutboundUrlGuard;

// cspell:ignore fffa

/**
 * Behavior of the SSRF egress guard (src/Http/OutboundUrlGuard.php) through fetch() and the HTTP client it sends with.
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
 * @command  vendor/bin/pest tests/Integration/Http/OutboundUrlGuardFetchTest.php
 */
afterEach(function (): void {
    // Restore the real A + AAAA resolver and its lookups so injected state never leaks.
    OutboundUrlGuard::setResolver(null);
    OutboundUrlGuard::setDnsLookups(null, null);
});

it("fetch() sends a HEAD request through the caller's configuration", function (): void {
    OutboundUrlGuard::setResolver(fn (string $host): array => ['93.184.216.34']);
    Http::fake(['*' => Http::response('', 200)]);

    OutboundUrlGuard::fetch('HEAD', 'http://public.example/feed', fn ($request) => $request->withHeaders(['X-Probe' => 'yes']));

    Http::assertSent(fn (Request $request): bool => $request->method() === 'HEAD' && $request->hasHeader('X-Probe', 'yes'));
    Http::assertSentCount(1);
});

it('fetch() returns a redirect that names no location', function (): void {
    OutboundUrlGuard::setResolver(fn (string $host): array => ['93.184.216.34']);
    Http::fake(['*' => Http::response('', 301)]);

    expect(OutboundUrlGuard::fetch('GET', 'http://public.example/feed')->status())->toBe(301);
    Http::assertSentCount(1);
});

it('fetch() resolves relative, root-relative and scheme-relative redirects against the current URL', function (): void {
    OutboundUrlGuard::setResolver(fn (string $host): array => ['93.184.216.34']);
    $locations = [
        'https://a.example:8443/dir/page' => 'next',
        'https://a.example:8443/dir/next' => '/abs?x=1',
        'https://a.example:8443/abs?x=1' => '//b.example/other',
        'https://b.example/other' => 'http://c.example',
        'http://c.example' => 'rel',
    ];
    Http::fake(fn (Request $request) => isset($locations[$request->url()])
        ? Http::response('', 302, ['Location' => $locations[$request->url()]])
        : Http::response('done', 200));

    $response = OutboundUrlGuard::fetch('GET', 'https://a.example:8443/dir/page', maxRedirects: 10);

    expect($response->body())->toBe('done')
        ->and(Http::recorded()->map(fn (array $pair): string => $pair[0]->url())->all())->toBe([
            'https://a.example:8443/dir/page',
            'https://a.example:8443/dir/next',
            'https://a.example:8443/abs?x=1',
            'https://b.example/other',
            'http://c.example',
            'http://c.example/rel',
        ]);
});

it('fetch() follows at most the given number of redirects', function (int $maxRedirects, int $sent): void {
    OutboundUrlGuard::setResolver(fn (string $host): array => ['93.184.216.34']);
    Http::fake(fn (Request $request) => Http::response('', 302, ['Location' => $request->url().'/more']));

    expect(fn (): Response => OutboundUrlGuard::fetch('GET', 'http://loop.example/a', maxRedirects: $maxRedirects))
        ->toThrow(RuntimeException::class, 'Too many redirects following: http://loop.example/a'.str_repeat('/more', $sent));
    Http::assertSentCount($sent);
})->with([
    'none' => [0, 1],
    'two' => [2, 3],
]);

it('fetch() follows five redirects when no limit is given', function (): void {
    OutboundUrlGuard::setResolver(fn (string $host): array => ['93.184.216.34']);
    Http::fake(fn (Request $request) => Http::response('', 302, ['Location' => $request->url().'/more']));

    expect(fn (): Response => OutboundUrlGuard::fetch('GET', 'http://loop.example/a'))
        ->toThrow(RuntimeException::class, 'Too many redirects following: http://loop.example/a'.str_repeat('/more', 6));
    Http::assertSentCount(6);
});

it('hands the pin to the HTTP client it sends with', function (): void {
    OutboundUrlGuard::setResolver(fn (string $host): array => ['93.184.216.34']);
    Http::fake(['*' => Http::response('ok', 200)]);
    // An object, since the configure callback is an arrow function and copies what it captures
    $sentCurl = new ArrayObject;

    OutboundUrlGuard::fetch('GET', 'http://public.example/feed', fn ($request) => $request->beforeSending(
        function ($sent, array $options) use ($sentCurl): void {
            $sentCurl[] = $options['curl'] ?? null;
        }
    ));

    expect($sentCurl->getArrayCopy())->toBe([[CURLOPT_RESOLVE => ['public.example:80:93.184.216.34']]]);
});

it('follows a 3xx status only', function (int $status, int $sent): void {
    OutboundUrlGuard::setResolver(fn (string $host): array => ['93.184.216.34']);
    Http::fake(fn (Request $request) => str_ends_with($request->url(), '/next')
        ? Http::response('next', 200)
        : Http::response('', $status, ['Location' => '/next']));

    OutboundUrlGuard::fetch('GET', 'http://public.example/start');

    Http::assertSentCount($sent);
})->with([
    '299' => [299, 1],
    '300' => [300, 2],
    '399' => [399, 2],
    '400' => [400, 1],
]);

it('builds a pin from a scheme in any case, and refuses an unparseable URL as a non-http(s) one', function (): void {
    OutboundUrlGuard::setResolver(fn (string $host): array => ['93.184.216.34']);

    expect(OutboundUrlGuard::resolveMapFor('HTTPS://feeds.example.com/rss'))->toBe(['feeds.example.com:443:93.184.216.34'])
        ->and(fn (): array => OutboundUrlGuard::resolveMapFor('http:///feed'))->toThrow(RuntimeException::class, 'Refusing non-http(s) URL: http:///feed');
});

it('refuses CGNAT and benchmarking space only inside their ranges', function (string $ip, bool $allowed): void {
    expect(OutboundUrlGuard::isAllowedUrl("http://{$ip}/"))->toBe($allowed);
})->with([
    'just below CGNAT' => ['100.63.255.255', true],
    'just above CGNAT' => ['100.128.0.1', true],
    'a CGNAT second octet under another first octet' => ['8.64.0.1', true],
    'just below benchmarking' => ['198.17.0.1', true],
    'just above benchmarking' => ['198.20.0.1', true],
    'a benchmarking second octet under another first octet' => ['8.18.0.1', true],
]);

it('refuses deprecated site-local IPv6 across fec0::/10 only', function (string $ip, bool $allowed): void {
    expect(OutboundUrlGuard::isAllowedUrl("http://[{$ip}]/"))->toBe($allowed);
})->with([
    'fe00::/9 below it' => ['fe00::1', true],
    'fe40:: below it' => ['fe40::1', true],
    'a site-local second byte under another first byte' => ['2fc0::1', true],
    'fec1::, inside it' => ['fec1::1', false],
    'fee0::, high inside it' => ['fee0::1', false],
]);

it('reads a bracketed host the same as a bare one when matching the list', function (): void {
    expect(OutboundUrlGuard::isListedHost('[inside.uams.edu]', ['inside.uams.edu']))->toBeTrue();
});

it('admits a listed host to 192.168/16 only as a pair of octets, not to any x.168 address', function (): void {
    // Loopback with a second octet of 168: refused for everyone, listed or not
    OutboundUrlGuard::setResolver(fn (string $host): array => ['127.168.0.1']);

    expect(fn (): array => OutboundUrlGuard::resolveMapFor('http://inside.uams.edu/', ['inside.uams.edu']))
        ->toThrow(RuntimeException::class, 'Refusing host that resolves to a non-public address: inside.uams.edu');
});
