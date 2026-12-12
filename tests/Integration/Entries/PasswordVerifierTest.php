<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Statamic\Entries\Entry;
use UAMSWeb\Aether\Shared\Entries\PasswordVerifier;

/**
 * `PasswordVerifier` verifies against a hash and nothing else.
 *
 * The load-bearing cases are the ones that would silently pass again if a
 * plain-text fallback came back: a plain-text stored password must be rejected
 * even when the submitted password matches it exactly, and `is_password_hashed`
 * must not be consulted in either direction.
 *
 * Entries are real `Statamic\Entries\Entry` instances rather than mocks: the
 * verifier only reads `get()` and `id()`, both of which a bare entry serves from
 * its own data.
 *
 * @command  vendor/bin/pest tests/Integration/Entries/PasswordVerifierTest.php
 */

/**
 * Build an entry carrying a stored password and a hashed flag.
 *
 * The flag is always written so that a verifier which starts trusting it fails a
 * test here rather than silently passing.
 *
 * @param  mixed  $storedPassword  The value stored in `visibility_password`
 * @param  bool  $hashedFlag  The value stored in `is_password_hashed`
 * @return Entry The entry to verify against
 */
function passwordVerifierEntry(
    mixed $storedPassword,
    bool $hashedFlag = false
): Entry {
    $entry = new Entry;

    $entry->id('entry-1');
    $entry->set('visibility_password', $storedPassword);
    $entry->set('is_password_hashed', $hashedFlag);

    return $entry;
}

it('accepts the correct password against a stored hash', function (): void {
    $entry = passwordVerifierEntry(Hash::make('correct-horse'), hashedFlag: true);

    expect((new PasswordVerifier)->verify($entry, 'correct-horse'))->toBeTrue();
});

it('rejects an incorrect password against a stored hash', function (): void {
    $entry = passwordVerifierEntry(Hash::make('correct-horse'), hashedFlag: true);

    expect((new PasswordVerifier)->verify($entry, 'wrong-horse'))->toBeFalse();
});

it('rejects a plain-text stored password even when the submitted value matches it', function (): void {
    $entry = passwordVerifierEntry('audit-secret-pw');

    expect((new PasswordVerifier)->verify($entry, 'audit-secret-pw'))->toBeFalse();
});

it('logs a warning naming the entry when the stored password is not a hash', function (): void {
    $logSpy = Log::spy();

    (new PasswordVerifier)->verify(passwordVerifierEntry('audit-secret-pw'), 'audit-secret-pw');

    $logSpy->shouldHaveReceived('warning', [
        Mockery::on(
            static fn (mixed $message): bool => \is_string($message)
                && \str_contains($message, 'non-hashed visibility_password')
        ),
        ['entry' => 'entry-1'],
    ]);
});

it('logs a null entry when a non-hashed password belongs to an entry with no id', function (): void {
    $logSpy = Log::spy();

    $entry = new Entry;
    $entry->set('visibility_password', 'audit-secret-pw');

    (new PasswordVerifier)->verify($entry, 'audit-secret-pw');

    $logSpy->shouldHaveReceived('warning', [
        Mockery::type('string'),
        ['entry' => null],
    ]);
});

it('ignores is_password_hashed and trusts the stored value', function (): void {
    $entry = passwordVerifierEntry(Hash::make('correct-horse'), hashedFlag: false);

    expect((new PasswordVerifier)->verify($entry, 'correct-horse'))->toBeTrue();
});

it('rejects a plain-text stored password whose flag wrongly claims a hash', function (): void {
    $entry = passwordVerifierEntry('audit-secret-pw', hashedFlag: true);

    expect((new PasswordVerifier)->verify($entry, 'audit-secret-pw'))->toBeFalse();
});

it('rejects an entry with no stored password', function (): void {
    expect((new PasswordVerifier)->verify(passwordVerifierEntry(null), 'anything'))->toBeFalse();
});

it('rejects an entry whose stored password is an empty string', function (): void {
    expect((new PasswordVerifier)->verify(passwordVerifierEntry(''), ''))->toBeFalse();
});

it('does not warn when the entry simply has no password stored', function (): void {
    // An absent password is an ordinary state, so it must take the early return
    // rather than the not-a-hash branch. Both deny access, so only the absence
    // of a warning tells them apart.
    $logSpy = Log::spy();

    (new PasswordVerifier)->verify(passwordVerifierEntry(''), 'anything');
    (new PasswordVerifier)->verify(passwordVerifierEntry(null), 'anything');

    $logSpy->shouldNotHaveReceived('warning');
});

it('rejects an entry whose stored password is not a string', function (): void {
    $entry = passwordVerifierEntry(['not', 'a', 'string']);

    expect((new PasswordVerifier)->verify($entry, 'anything'))->toBeFalse();
});
