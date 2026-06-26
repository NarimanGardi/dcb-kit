<?php

use Gardi\DcbKit\Support\Signature;
use Gardi\DcbKit\Verification\HmacVerifier;
use Gardi\DcbKit\Verification\NoVerification;

it('hmac verifier accepts a valid signature and rejects bad ones', function () {
    $body = '{"a":1}';
    $signature = Signature::hmac($body, 'secret');

    expect((new HmacVerifier('secret'))->verify($body, $signature))->toBeTrue()
        ->and((new HmacVerifier('secret'))->verify($body, 'nope'))->toBeFalse()
        ->and((new HmacVerifier('wrong-secret'))->verify($body, $signature))->toBeFalse();
});

it('no-verification always returns true', function () {
    expect((new NoVerification())->verify('anything', ''))->toBeTrue();
});
