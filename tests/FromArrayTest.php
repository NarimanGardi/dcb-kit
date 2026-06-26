<?php

use Gardi\DcbKit\Callbacks\CallbackType;
use Gardi\DcbKit\CarrierManager;
use Gardi\DcbKit\Money;
use Gardi\DcbKit\Support\Signature;
use Gardi\DcbKit\Tests\FakeTransport;

function configTransport(): FakeTransport
{
    return new FakeTransport(fn ($method, $url, $payload, $headers) => str_ends_with($url, '/charge')
        ? ['ok' => true, 'txn' => 'txn_1']
        : ['ok' => true]);
}

/** @return array<string, array<string, mixed>> */
function acmeConfig(): array
{
    return [
        'acme' => [
            'base_url' => 'https://api.acme.test',
            'auth' => ['type' => 'bearer', 'token' => 'tok_acme'],
            'verifier' => ['type' => 'hmac', 'secret' => 's3cr3t'],
            'statuses' => [
                'BILL_OK' => 'charged',
                'NO_FUNDS' => 'insufficient_balance',
            ],
            'status_field' => 'event',
            'success_field' => 'ok',
            'transaction_id_field' => 'txn',
        ],
    ];
}

it('builds working carriers entirely from a config array', function () {
    $manager = CarrierManager::fromArray(acmeConfig(), configTransport());

    expect($manager->has('acme'))->toBeTrue()
        ->and($manager->carriers())->toBe(['acme']);

    $result = $manager->gateway('acme')->charge('9647501234567', Money::of(500, 'IQD'), 'ref');
    expect($result->successful)->toBeTrue()
        ->and($result->transactionId)->toBe('txn_1');

    $event = $manager->gateway('acme')->parseCallback(['event' => 'NO_FUNDS', 'msisdn' => '964750']);
    expect($event->type)->toBe(CallbackType::InsufficientBalance);
});

it('wires the configured auth and verifier from config', function () {
    $transport = configTransport();
    $manager = CarrierManager::fromArray(acmeConfig(), $transport);

    $manager->gateway('acme')->charge('964750', Money::of(100, 'IQD'), 'ref');
    expect($transport->calls[0]['headers']['Authorization'])->toBe('Bearer tok_acme');

    $body = '{"x":1}';
    $signature = Signature::hmac($body, 's3cr3t');
    expect($manager->gateway('acme')->verifyCallback($body, $signature))->toBeTrue()
        ->and($manager->gateway('acme')->verifyCallback($body, 'bad'))->toBeFalse();
});
