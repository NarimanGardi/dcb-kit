<?php

use Gardi\DcbKit\Support\Signature;

it('verifies a matching signature', function () {
    $payload = '{"event":"charge","amount":500}';
    $signature = Signature::hmac($payload, 'shared-secret');

    expect(Signature::verify($payload, $signature, 'shared-secret'))->toBeTrue();
});

it('rejects a wrong signature or wrong secret', function () {
    $payload = '{"event":"charge","amount":500}';
    $signature = Signature::hmac($payload, 'shared-secret');

    expect(Signature::verify($payload, $signature, 'other-secret'))->toBeFalse()
        ->and(Signature::verify($payload, 'deadbeef', 'shared-secret'))->toBeFalse();
});
