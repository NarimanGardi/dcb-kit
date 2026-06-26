<?php

use Gardi\DcbKit\Callbacks\CallbackType;
use Gardi\DcbKit\Callbacks\StatusMap;

it('resolves mapped codes and falls back to Unknown', function () {
    $map = StatusMap::make([
        'ACTIVATION' => CallbackType::Subscribed,
        'NO_FUNDS' => CallbackType::InsufficientBalance,
    ]);

    expect($map->resolve('ACTIVATION'))->toBe(CallbackType::Subscribed)
        ->and($map->resolve('NO_FUNDS'))->toBe(CallbackType::InsufficientBalance)
        ->and($map->resolve('anything-else'))->toBe(CallbackType::Unknown);
});

it('reports whether a code is mapped', function () {
    $map = StatusMap::make(['CANCEL' => CallbackType::Unsubscribed]);

    expect($map->has('CANCEL'))->toBeTrue()
        ->and($map->has('NOPE'))->toBeFalse();
});
