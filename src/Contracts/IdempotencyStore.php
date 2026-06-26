<?php

namespace Gardi\DcbKit\Contracts;

use Gardi\DcbKit\Results\ChargeResult;

/**
 * Remembers the result of a charge by its reference so the same reference is
 * never charged twice on your side. Back it with whatever you trust — Redis, a
 * unique-indexed table, etc. (InMemoryIdempotencyStore is single-process only).
 */
interface IdempotencyStore
{
    /** The result previously stored for this reference, or null if unseen. */
    public function get(string $reference): ?ChargeResult;

    public function put(string $reference, ChargeResult $result): void;
}
