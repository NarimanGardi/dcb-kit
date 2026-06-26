<?php

use Gardi\DcbKit\CallbackUrl;

it('accepts a valid URL', function () {
    expect((string) new CallbackUrl('https://app.test/webhooks/dcb'))->toBe('https://app.test/webhooks/dcb');
});

it('rejects an invalid URL', function () {
    expect(fn () => new CallbackUrl('not a url'))->toThrow(InvalidArgumentException::class);
});

it('builds a per-carrier URL from a base', function () {
    expect((string) CallbackUrl::for('https://app.test/webhooks/dcb/', 'mtn-gh'))
        ->toBe('https://app.test/webhooks/dcb/mtn-gh');
});
