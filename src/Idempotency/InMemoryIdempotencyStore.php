<?php

namespace Gardi\DcbKit\Idempotency;

use Gardi\DcbKit\Contracts\IdempotencyStore;
use Gardi\DcbKit\Results\ChargeResult;

/** A non-persistent store for tests and single-process use. Not for production. */
final class InMemoryIdempotencyStore implements IdempotencyStore
{
    /** @var array<string, ChargeResult> */
    private array $results = [];

    public function get(string $reference): ?ChargeResult
    {
        return $this->results[$reference] ?? null;
    }

    public function put(string $reference, ChargeResult $result): void
    {
        $this->results[$reference] = $result;
    }
}
