<?php

namespace Gardi\DcbKit\Auth;

use Gardi\DcbKit\Contracts\Authentication;

final class BasicAuth implements Authentication
{
    public function __construct(
        private readonly string $username,
        private readonly string $password,
    ) {
    }

    public function apply(string $method, string $url, array $payload, array $headers): array
    {
        $headers['Authorization'] = 'Basic '.base64_encode("{$this->username}:{$this->password}");

        return ['url' => $url, 'headers' => $headers];
    }
}
