<?php

namespace Gardi\DcbKit\Results;

final class ChargeResult
{
    /** @param array<string, mixed> $raw */
    public function __construct(
        public readonly bool $successful,
        public readonly ?string $transactionId = null,
        public readonly ?string $failureReason = null,
        public readonly array $raw = [],
    ) {
    }
}
