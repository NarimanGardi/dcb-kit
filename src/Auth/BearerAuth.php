<?php

namespace Gardi\DcbKit\Auth;

use Gardi\DcbKit\Contracts\Authentication;

final class BearerAuth implements Authentication
{
    public function __construct(private readonly string $token)
    {
    }

    public function apply(string $method, string $url, array $payload, array $headers): array
    {
        $headers['Authorization'] = "Bearer {$this->token}";

        return ['url' => $url, 'headers' => $headers];
    }
}
