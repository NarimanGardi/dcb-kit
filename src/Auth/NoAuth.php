<?php

namespace Gardi\DcbKit\Auth;

use Gardi\DcbKit\Contracts\Authentication;

/** No authentication (e.g. carriers that allowlist your IP instead). */
final class NoAuth implements Authentication
{
    public function apply(string $method, string $url, array $payload, array $headers): array
    {
        return ['url' => $url, 'headers' => $headers];
    }
}
