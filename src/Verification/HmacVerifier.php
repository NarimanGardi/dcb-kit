<?php

namespace Gardi\DcbKit\Verification;

use Gardi\DcbKit\Contracts\CallbackVerifier;
use Gardi\DcbKit\Support\Signature;

/** Verifies an HMAC of the raw body (constant-time). The common case. */
final class HmacVerifier implements CallbackVerifier
{
    public function __construct(
        private readonly string $secret,
        private readonly string $algo = 'sha256',
    ) {
    }

    public function verify(string $rawBody, string $signature): bool
    {
        return Signature::verify($rawBody, $signature, $this->secret, $this->algo);
    }
}
