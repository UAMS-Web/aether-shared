<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Http;
use UAMSWeb\Aether\Shared\Http\OutboundUrlGuard;

// cspell:ignore fffa

/**
 * Behavior of the SSRF egress guard (src/Http/OutboundUrlGuard.php) when it reads embedded, obfuscated and resolved addresses.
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
 * @command  vendor/bin/pest tests/Integration/Http/OutboundUrlGuardAddressParsingTest.php
 */
afterEach(function (): void {
    // Restore the real A + AAAA resolver and its lookups so injected state never leaks.
    OutboundUrlGuard::setResolver(null);
    OutboundUrlGuard::setDnsLookups(null, null);
});

it('reads an IPv6 address as v4-mapped or NAT64 only when every other prefix byte is zero', function (string $ip, bool $allowed): void {
    expect(OutboundUrlGuard::isAllowedUrl("http://[{$ip}]/"))->toBe($allowed);
})->with([
    'v4-mapped rfc1918 refused' => ['::ffff:a00:5', false],
    'a nonzero first byte is not v4-mapped' => ['1::ffff:a00:5', true],
    'a nonzero tenth byte is not v4-mapped' => ['::1:ffff:a00:5', true],
    'nat64 rfc1918 refused' => ['64:ff9b::a00:5', false],
    'a nonzero twelfth byte is not the /96 nat64 prefix' => ['64:ff9b::1:0:a00:5', true],
]);

it('reads an embedded IPv4 address only behind its exact prefix', function (string $ip): void {
    // Each address carries 10.0.0.5 where an embedding would put it, behind a
    // prefix one byte away from a real one, so reading it as embedded refuses it
    expect(OutboundUrlGuard::isAllowedUrl("http://[{$ip}]/"))->toBeTrue();
})->with([
    'v4-mapped with only byte 10 set' => ['::ff00:a00:5'],
    'v4-mapped with only byte 11 set' => ['::ff:a00:5'],
    'v4-mapped with a nonzero first byte' => ['100::ffff:a00:5'],
    'nat64 with only a zero first byte' => ['0:1::a00:5'],
    'nat64 with only bytes 2 and 3 matching' => ['1:ff9b::a00:5'],
    'nat64 with only byte 3 matching' => ['0:9b::a00:5'],
    'nat64 with a nonzero fifth byte' => ['64:ff9b:100::a00:5'],
    'nat64 with a nonzero twelfth byte' => ['64:ff9b::1:a00:5'],
    'teredo with a nonzero third byte' => ['2001:100:808:808::f5ff:fffa'],
    'teredo with a nonzero fourth byte' => ['2001:1:808:808::f5ff:fffa'],
]);

it('reads a Teredo client from bytes 12 to 15, each XOR 0xFF', function (): void {
    // The client is 192.168.1.1; the port byte before it and the bytes after its
    // first two octets each decode to a public octet, so reading the wrong byte allows it
    expect(OutboundUrlGuard::isAllowedUrl('http://[2001:0:808:808:0:f7f7:3f57:fefe]/'))->toBeFalse();
});

it('reads only well-formed obfuscated IPv4 hosts as addresses, leaving the rest to the resolver', function (string $host, bool $allowed): void {
    // The injected resolver answers public for anything, so a refusal means the host was read as an address
    OutboundUrlGuard::setResolver(fn (string $host): array => ['93.184.216.34']);

    expect(OutboundUrlGuard::isAllowedHost($host))->toBe($allowed);
})->with([
    'three parts, loopback' => ['127.0.1', false],
    'three parts, a 16-bit final part' => ['10.0.256', false],
    'two parts, a 24-bit final part' => ['10.16777215', false],
    'a leading part above 255' => ['256.0.0.1', true],
    'a final part above 255 in four parts' => ['1.0.0.256', true],
    'a final part above 24 bits in two parts' => ['1.16777216', true],
    'five parts' => ['1.2.3.4.5', true],
]);

it('refuses a Teredo address whose server is private, whatever its client', function (): void {
    // The server 192.168.1.1 sits in bytes 4 to 7 and the client decodes to 8.8.8.8, so
    // dropping the server, or reading it one byte late (168.1.1.0), allows the address
    expect(OutboundUrlGuard::isAllowedUrl('http://[2001:0:c0a8:101::f7f7:f7f7]/'))->toBeFalse();
});

it('pins an obfuscated IPv4 host to the exact address it spells', function (string $host): void {
    // The resolver answers an address one below the spelled one, so a host misread as a
    // name, a part shifted to the wrong byte, or a dropped low bit pins something else
    OutboundUrlGuard::setResolver(fn (string $host): array => ['93.184.216.34']);

    expect(OutboundUrlGuard::resolveMapFor("http://{$host}/"))->toBe(["{$host}:80:93.184.216.35"]);
})->with([
    'one decimal part' => ['1572395043'],
    'one hex part' => ['0x5db8d823'],
    'one hex part with an upper-case prefix' => ['0X5DB8D823'],
    'two parts' => ['93.0xb8d823'],
    'three parts' => ['93.184.0xd823'],
    'four hex parts' => ['0x5d.0xb8.0xd8.0x23'],
    'four octal parts' => ['0135.0270.0330.043'],
]);

it('reads each part of an obfuscated IPv4 host up to its exact limit', function (string $host, ?string $pinned): void {
    // A host past a limit is a name, so the resolver's 93.184.216.34 is pinned for it;
    // a null expectation is an address the guard refuses
    OutboundUrlGuard::setResolver(fn (string $host): array => ['93.184.216.34']);

    if ($pinned === null) {
        expect(fn (): array => OutboundUrlGuard::resolveMapFor("http://{$host}/"))
            ->toThrow(RuntimeException::class, 'Refusing host that resolves to a non-public address: '.$host);

        return;
    }

    expect(OutboundUrlGuard::resolveMapFor("http://{$host}/"))->toBe(["{$host}:80:{$pinned}"]);
})->with([
    'one part at 32 bits' => ['4294967295', null],
    'one part past 32 bits' => ['4294967296', '93.184.216.34'],
    'two parts at 24 bits' => ['1.16777215', '1.255.255.255'],
    'two parts past 24 bits' => ['1.16777216', '93.184.216.34'],
    'three parts at 16 bits' => ['1.2.65535', '1.2.255.255'],
    'three parts past 16 bits' => ['1.2.65536', '93.184.216.34'],
    'four parts at 8 bits' => ['01.2.3.255', '1.2.3.255'],
    'four parts past 8 bits' => ['01.2.3.256', '93.184.216.34'],
    'a first part past 8 bits' => ['256.1', '93.184.216.34'],
    'a leading part at 8 bits' => ['1.255.1', '1.255.0.1'],
    'a leading part past 8 bits' => ['1.256.1', '93.184.216.34'],
    'an empty host part' => ['1..1', '93.184.216.34'],
    'a hex prefix with no digits' => ['0x.1', '93.184.216.34'],
    'a decimal part with a leading zero' => ['08.1', '93.184.216.34'],
]);

it('combines the A and AAAA records with the addresses gethostbynamel answers, once each', function (): void {
    $asked = [];
    OutboundUrlGuard::setDnsLookups(
        function (string $host, int $types) use (&$asked): array {
            $asked[] = [$host, $types];

            // A record and AAAA record shapes, plus two whose address is not text
            return [
                ['type' => 'A', 'ip' => '93.184.216.34'],
                ['type' => 'AAAA', 'ipv6' => '2606:2800:220:1:248:1893:25c8:1946'],
                ['type' => 'A', 'ip' => 42],
                ['type' => 'AAAA', 'ipv6' => false],
            ];
        },
        fn (string $host): array => ['93.184.216.34', '93.184.216.35'],
    );

    expect(OutboundUrlGuard::resolveMapFor('http://dual.example/'))->toBe([
        'dual.example:80:93.184.216.34',
        'dual.example:80:[2606:2800:220:1:248:1893:25c8:1946]',
        'dual.example:80:93.184.216.35',
    ])
        ->and($asked)->toBe([['dual.example', DNS_A | DNS_AAAA]]);
});

it('takes the addresses gethostbynamel answers when the record lookup fails', function (): void {
    OutboundUrlGuard::setDnsLookups(
        fn (string $host, int $types): false => false,
        fn (string $host): array => ['93.184.216.34'],
    );

    expect(OutboundUrlGuard::resolveMapFor('http://a-only.example/'))->toBe(['a-only.example:80:93.184.216.34']);
});

it('takes the records when gethostbynamel fails, and allows a name neither lookup answers', function (): void {
    OutboundUrlGuard::setDnsLookups(
        fn (string $host, int $types): array => $host === 'aaaa-only.example' ? [['type' => 'AAAA', 'ipv6' => '2606:2800:220:1:248:1893:25c8:1946']] : [],
        fn (string $host): false => false,
    );

    expect(OutboundUrlGuard::resolveMapFor('http://aaaa-only.example/'))->toBe(['aaaa-only.example:80:[2606:2800:220:1:248:1893:25c8:1946]'])
        ->and(OutboundUrlGuard::resolveMapFor('http://nowhere.example/'))->toBe([]);
});

it('resolves a name itself when no resolver is injected', function (): void {
    // localhost resolves from the hosts file on every supported platform; the DNS record
    // lookup that runs first comes back empty for it
    OutboundUrlGuard::setResolver(null);

    expect(OutboundUrlGuard::isAllowedHost('localhost'))->toBeFalse();
});
