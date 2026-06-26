<?php

use Gardi\DcbKit\CarrierManager;
use Gardi\DcbKit\Exceptions\UnknownCarrierException;
use Gardi\DcbKit\Tests\FakeCarrier;

it('registers and resolves a gateway', function () {
    $manager = new CarrierManager;
    $manager->register(new FakeCarrier);

    expect($manager->gateway('fake'))->toBeInstanceOf(FakeCarrier::class)
        ->and($manager->has('fake'))->toBeTrue();
});

it('builds a lazily-registered factory once', function () {
    $manager = new CarrierManager;
    $built = 0;

    $manager->extend('lazy', function () use (&$built) {
        $built++;

        return new FakeCarrier;
    });

    $manager->gateway('lazy');
    $manager->gateway('lazy');

    expect($built)->toBe(1)
        ->and($manager->carriers())->toContain('lazy');
});

it('throws for an unknown carrier', function () {
    expect(fn () => (new CarrierManager)->gateway('nope'))->toThrow(UnknownCarrierException::class);
});
