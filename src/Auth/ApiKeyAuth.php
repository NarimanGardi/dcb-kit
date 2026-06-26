<?php

namespace Gardi\DcbKit\Auth;

use Gardi\DcbKit\Contracts\Authentication;

final class ApiKeyAuth implements Authentication
{
    public function __construct(
        private readonly string $key,
        private readonly string $header = 'X-API-Key',
    ) {
    }

    public function apply(string $method, string $url, array $payload, array $headers): array
    {
        $headers[$this->header] = $this->key;

        return ['url' => $url, 'headers' => $headers];
    }
}
