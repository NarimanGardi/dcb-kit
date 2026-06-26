<?php

namespace Gardi\DcbKit\Contracts;

/**
 * Verifies an incoming callback is genuinely from the carrier. Works on the raw
 * request body (the bytes you received), since that's what a carrier signs —
 * re-encoding a parsed array would change it. Decode inside the strategy if you
 * need fields.
 */
interface CallbackVerifier
{
    public function verify(string $rawBody, string $signature): bool;
}
