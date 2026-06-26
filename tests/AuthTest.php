<?php

use Gardi\DcbKit\Auth\ApiKeyAuth;
use Gardi\DcbKit\Auth\BasicAuth;
use Gardi\DcbKit\Auth\BearerAuth;
use Gardi\DcbKit\Auth\NoAuth;
use Gardi\DcbKit\Auth\QueryKeyAuth;

it('bearer auth adds an Authorization header', function () {
    $result = (new BearerAuth('tok'))->apply('POST', 'https://x.test/charge', [], []);

    expect($result['headers']['Authorization'])->toBe('Bearer tok')
        ->and($result['url'])->toBe('https://x.test/charge');
});

it('api-key auth adds the header, defaulting to X-API-Key', function () {
    expect((new ApiKeyAuth('k'))->apply('POST', 'https://x.test', [], [])['headers']['X-API-Key'])->toBe('k')
        ->and((new ApiKeyAuth('k', 'X-Token'))->apply('POST', 'https://x.test', [], [])['headers']['X-Token'])->toBe('k');
});

it('basic auth base64-encodes the credentials', function () {
    $headers = (new BasicAuth('user', 'pass'))->apply('POST', 'https://x.test', [], [])['headers'];

    expect($headers['Authorization'])->toBe('Basic '.base64_encode('user:pass'));
});

it('query-key auth appends the key, choosing ? or & correctly', function () {
    expect((new QueryKeyAuth('k'))->apply('GET', 'https://x.test/c', [], [])['url'])->toBe('https://x.test/c?api_key=k')
        ->and((new QueryKeyAuth('k', 'token'))->apply('GET', 'https://x.test/c?a=1', [], [])['url'])->toBe('https://x.test/c?a=1&token=k');
});

it('no auth leaves url and headers untouched', function () {
    expect((new NoAuth())->apply('POST', 'https://x.test', [], ['X' => 'y']))
        ->toBe(['url' => 'https://x.test', 'headers' => ['X' => 'y']]);
});
