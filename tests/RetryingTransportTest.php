<?php

use Gardi\DcbKit\Tests\FakeTransport;
use Gardi\DcbKit\Transport\RetryingTransport;

it('returns the first successful response without retrying', function () {
    $calls = 0;
    $inner = new FakeTransport(function () use (&$calls) {
        $calls++;

        return ['ok' => true];
    });

    $transport = new RetryingTransport($inner, sleeper: fn () => null);

    expect($transport->request('POST', 'https://x.test', []))->toBe(['ok' => true])
        ->and($calls)->toBe(1);
});

it('retries failures with exponential backoff, then succeeds', function () {
    $attempts = 0;
    $inner = new FakeTransport(function () use (&$attempts) {
        $attempts++;
        if ($attempts < 3) {
            throw new RuntimeException('transient');
        }

        return ['ok' => true];
    });

    $slept = [];
    $transport = new RetryingTransport($inner, maxAttempts: 3, baseDelayMs: 10, sleeper: function (int $us) use (&$slept) {
        $slept[] = $us;
    });

    expect($transport->request('POST', 'https://x.test', []))->toBe(['ok' => true])
        ->and($attempts)->toBe(3)
        ->and($slept)->toBe([10000, 20000]); // 10ms then 20ms, in microseconds
});

it('rethrows after exhausting the attempts', function () {
    $inner = new FakeTransport(fn () => throw new RuntimeException('always fails'));
    $transport = new RetryingTransport($inner, maxAttempts: 2, sleeper: fn () => null);

    expect(fn () => $transport->request('POST', 'https://x.test', []))
        ->toThrow(RuntimeException::class, 'always fails');
});

it('does not retry when retryOn rejects the error', function () {
    $attempts = 0;
    $inner = new FakeTransport(function () use (&$attempts) {
        $attempts++;
        throw new RuntimeException('do not retry');
    });

    $transport = new RetryingTransport($inner, maxAttempts: 3, retryOn: fn () => false, sleeper: fn () => null);

    expect(fn () => $transport->request('POST', 'https://x.test', []))->toThrow(RuntimeException::class)
        ->and($attempts)->toBe(1);
});
