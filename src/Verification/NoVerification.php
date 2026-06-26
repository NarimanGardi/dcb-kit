<?php

namespace Gardi\DcbKit\Verification;

use Gardi\DcbKit\Contracts\CallbackVerifier;

/**
 * No cryptographic verification — always returns true. Use ONLY when the carrier
 * doesn't sign callbacks and you protect the endpoint another way (IP allowlist,
 * mTLS, a secret path). Never the right choice for a public, unprotected route.
 */
final class NoVerification implements CallbackVerifier
{
    public function verify(string $rawBody, string $signature): bool
    {
        return true;
    }
}
