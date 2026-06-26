<?php

namespace Gardi\DcbKit\Support;

/**
 * HMAC signing/verification for carrier callbacks. Verification is
 * constant-time (hash_equals) to avoid timing attacks. Carriers that sign
 * differently can ignore this and implement verifyCallback() their own way.
 */
final class Signature
{
    public static function hmac(string $payload, string $secret, string $algo = 'sha256'): string
    {
        return hash_hmac($algo, $payload, $secret);
    }

    public static function verify(string $payload, string $signature, string $secret, string $algo = 'sha256'): bool
    {
        return hash_equals(self::hmac($payload, $secret, $algo), $signature);
    }
}
