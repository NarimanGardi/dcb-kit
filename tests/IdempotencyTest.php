<?php

use Gardi\DcbKit\Idempotency\IdempotentGateway;
use Gardi\DcbKit\Idempotency\InMemoryIdempotencyStore;
use Gardi\DcbKit\Money;
use Gardi\DcbKit\Tests\FakeCarrier;

it('charges once per reference and replays the stored result', function () {
    $store = new InMemoryIdempotencyStore();
    $gateway = new IdempotentGateway(new FakeCarrier(), $store);

    $first = $gateway->charge('9647501234567', Money::of(500, 'IQD'), 'order-1');
    $second = $gateway->charge('9647501234567', Money::of(500, 'IQD'), 'order-1');

    expect($first->successful)->toBeTrue()
        ->and($second)->toBe($first)            // same object, replayed from the store
        ->and($store->get('order-1'))->toBe($first);
});

it('does not remember a failed charge, so it can be retried', function () {
    $store = new InMemoryIdempotencyStore();
    $gateway = new IdempotentGateway(new FakeCarrier(), $store);

    // FakeCarrier treats numbers ending in 0000 as out of funds.
    $result = $gateway->charge('9647500000', Money::of(500, 'IQD'), 'order-2');

    expect($result->successful)->toBeFalse()
        ->and($store->get('order-2'))->toBeNull();
});

it('delegates the rest of the gateway to the inner carrier', function () {
    $gateway = new IdempotentGateway(new FakeCarrier(), new InMemoryIdempotencyStore());

    expect($gateway->name())->toBe('fake')
        ->and($gateway->subscribe('9647501234567', 'plan')->active)->toBeTrue();
});
