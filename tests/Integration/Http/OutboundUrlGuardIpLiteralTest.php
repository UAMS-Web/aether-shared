<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Http;
use UAMSWeb\Aether\Shared\Http\OutboundUrlGuard;

// cspell:ignore fffa

/**
 * Behavior of the SSRF egress guard (src/Http/OutboundUrlGuard.php) for IP-literal hosts and URL schemes.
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
 * @command  vendor/bin/pest tests/Integration/Http/OutboundUrlGuardIpLiteralTest.php
 */
afterEach(function (): void {
    // Restore the real A + AAAA resolver and its lookups so injected state never leaks.
    OutboundUrlGuard::setResolver(null);
    OutboundUrlGuard::setDnsLookups(null, null);
});

it('blocks internal IP-literal hosts and non-http(s) schemes', function (string $url): void {
    expect(OutboundUrlGuard::isAllowedUrl($url))->toBeFalse();
})->with([
    'loopback' => ['http://127.0.0.1/feed'],
    'loopback with redis port' => ['http://127.0.0.1:6379/'],
    'cloud metadata link-local' => ['http://169.254.169.254/latest/meta-data/'],
    'rfc1918 10.x' => ['http://10.0.0.5/internal'],
    'rfc1918 172.16.x (https)' => ['https://172.16.4.2/admin'],
    'rfc1918 192.168.x' => ['http://192.168.1.1/'],
    'ipv6 loopback' => ['http://[::1]/'],
    'ipv6 ula fd00' => ['http://[fd00::1]/'],
    'ipv6 ula fc00' => ['http://[fc00::1]/'],
    'ipv6 link-local fe80' => ['http://[fe80::1]/'],
    'ipv6 site-local fec0 (NO_RES_RANGE gap)' => ['http://[fec0::1]/'],
    'ipv6 multicast ff02 (NO_RES_RANGE gap)' => ['http://[ff02::1]/'],
    'ipv6 v4-mapped loopback' => ['http://[::ffff:127.0.0.1]/'],
    'ipv6 v4-mapped metadata' => ['http://[::ffff:169.254.169.254]/'],
    'ipv6 v4-mapped rfc1918 10.x' => ['http://[::ffff:10.0.0.5]/'],
    'ipv6 nat64 wrapping loopback' => ['http://[64:ff9b::7f00:1]/'],
    'ipv6 nat64 wrapping metadata' => ['http://[64:ff9b::a9fe:a9fe]/'],
    // The RFC 8215 local-use prefix 64:ff9b:1::/48 is refused whole (UAMS-Web/uams-statamic-archive#3006): the
    // first carries 127.0.0.1 in its low bits, the second 10.0.0.5 in the RFC 6052
    // /48 layout (v4 bytes around the reserved "u" octet), and the third a public
    // 8.8.8.8, which is refused all the same.
    'ipv6 local-use nat64 wrapping loopback' => ['http://[64:ff9b:1::7f00:1]/'],
    'ipv6 local-use nat64 wrapping rfc1918 10.x' => ['http://[64:ff9b:1:a00:0:500::]/'],
    'ipv6 local-use nat64 wrapping public 8.8.8.8' => ['http://[64:ff9b:1:808:8:800::]/'],
    'ipv6 6to4 wrapping loopback' => ['http://[2002:7f00:1::]/'],
    'ipv6 6to4 wrapping rfc1918 192.168' => ['http://[2002:c0a8:101::]/'],
    // Teredo (2001:0::/32) carrying a public server (8.8.8.8) but an OBFUSCATED
    // RFC1918 client (10.0.0.1 → bytes XOR 0xff = f5ff:fffe). The obfuscated
    // client must be de-obfuscated and refused.
    'ipv6 teredo wrapping rfc1918 client' => ['http://[2001:0:808:808::f5ff:fffe]/'],
    'ipv4 cgnat 100.64/10' => ['http://100.64.1.1/'],
    'ipv4 cgnat 100.127 upper' => ['http://100.127.255.254/'],
    'ipv4 benchmark 198.18/15' => ['http://198.18.0.1/'],
    'ipv4 benchmark 198.19 upper' => ['http://198.19.255.254/'],
    // Obfuscated-IPv4-literal hosts (decimal/hex/octal/short/zero) are covered by
    // a dedicated F6 test with an injected resolver so they stay offline and
    // mutation-tight — they are intentionally NOT in this no-resolver dataset
    // (without normalization they would fall to real DNS and be non-deterministic).
    'unspecified 0.0.0.0' => ['http://0.0.0.0/'],
    'ipv6 unspecified' => ['http://[::]/'],
    'file scheme' => ['file:///etc/passwd'],
    'gopher scheme' => ['gopher://127.0.0.1:6379/'],
    'bare path (no scheme/host)' => ['/just/a/path'],
    'empty string' => [''],
    'non-http scheme with a public host' => ['ftp://93.184.216.34/'],
]);

it('allows public IP-literal http(s) hosts', function (string $url): void {
    expect(OutboundUrlGuard::isAllowedUrl($url))->toBeTrue();
})->with([
    'public ipv4' => ['http://93.184.216.34/'],
    'public ipv4 (https)' => ['https://8.8.8.8/resolve'],
    'public ipv6 literal' => ['http://[2606:2800:220:1:248:1893:25c8:1946]/'],
    // v4-mapped of a PUBLIC v4 must be allowed — FILTER_FLAG_NO_RES_RANGE wrongly
    // treats every v4-mapped address as reserved; the embedded-v4 classifier fixes
    // that regression so a legitimate ::ffff:<public-v4> AAAA is reachable again.
    'v4-mapped public 8.8.8.8' => ['http://[::ffff:8.8.8.8]/'],
    'nat64 wrapping public 8.8.8.8' => ['http://[64:ff9b::808:808]/'],
    // Neighbors of the refused local-use prefix 64:ff9b:1::/48 (UAMS-Web/uams-statamic-archive#3006) stay allowed:
    // each differs from the prefix in exactly one of its six bytes
    'local-use nat64 neighbor, byte 0' => ['http://[164:ff9b:1::808:808]/'],
    'local-use nat64 neighbor, byte 1' => ['http://[65:ff9b:1::808:808]/'],
    'local-use nat64 neighbor, byte 2' => ['http://[64:fe9b:1::808:808]/'],
    'local-use nat64 neighbor, byte 3' => ['http://[64:ff9a:1::808:808]/'],
    'local-use nat64 neighbor, byte 4' => ['http://[64:ff9b:101::808:808]/'],
    'local-use nat64 neighbor, byte 5' => ['http://[64:ff9b:2::808:808]/'],
    '6to4 wrapping public 8.8.8.8' => ['http://[2002:808:808::]/'],
    'teredo wrapping public server+client' => ['http://[2001:0:808:808::fefd:fcfb]/'],
]);
