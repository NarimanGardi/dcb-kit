<?php

use Gardi\DcbKit\Money;
use Gardi\DcbKit\Tests\FakeCarrier;

it('charges a number and returns a transaction id', function () {
    $result = (new FakeCarrier)->charge('9647501234567', Money::of(500, 'IQD'), 'ref-1');

    expect($result->successful)->toBeTrue()
        ->and($result->transactionId)->toBe('txn_ref-1');
});

it('reports insufficient balance without throwing', function () {
    $result = (new FakeCarrier)->charge('9647500000', Money::of(500, 'IQD'), 'ref-2');

    expect($result->successful)->toBeFalse()
        ->and($result->failureReason)->toBe('insufficient_balance');
});
