<?php

namespace Gardi\DcbKit\Auth;

use Gardi\DcbKit\Contracts\Authentication;

/** Appends an API key as a query-string parameter. */
final class QueryKeyAuth implements Authentication
{
    public function __construct(
        private readonly string $key,
        private readonly string $param = 'api_key',
    ) {
    }

    public function apply(string $method, string $url, array $payload, array $headers): array
    {
        $separator = str_contains($url, '?') ? '&' : '?';
        $url .= $separator.rawurlencode($this->param).'='.rawurlencode($this->key);

        return ['url' => $url, 'headers' => $headers];
    }
}
