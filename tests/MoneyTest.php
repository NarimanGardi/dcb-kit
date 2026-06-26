<?php

use Gardi\DcbKit\Money;

it('stores minor units and uppercases the currency', function () {
    $money = Money::of(1500, 'usd');

    expect($money->minorUnits)->toBe(1500)
        ->and($money->currency)->toBe('USD');
});

it('compares by value', function () {
    expect(Money::of(100, 'IQD')->equals(Money::of(100, 'IQD')))->toBeTrue()
        ->and(Money::of(100, 'IQD')->equals(Money::of(200, 'IQD')))->toBeFalse();
});

it('rejects negative amounts and malformed currencies', function () {
    expect(fn () => new Money(-1, 'USD'))->toThrow(InvalidArgumentException::class);
    expect(fn () => new Money(1, 'US'))->toThrow(InvalidArgumentException::class);
});
