<?php

use Gardi\DcbKit\Support\Arr;

it('reads nested values by dot path', function () {
    $data = ['data' => ['txn' => ['id' => 'txn_1']]];

    expect(Arr::get($data, 'data.txn.id'))->toBe('txn_1')
        ->and(Arr::get(['status' => 'ok'], 'status'))->toBe('ok');
});

it('returns the default when any segment is missing', function () {
    expect(Arr::get(['a' => 1], 'a.b.c', 'fallback'))->toBe('fallback')
        ->and(Arr::get([], 'missing'))->toBeNull();
});
