<?php

namespace Gardi\DcbKit\Results;

final class SubscriptionResult
{
    /** @param array<string, mixed> $raw */
    public function __construct(
        public readonly bool $active,
        public readonly ?string $subscriptionId = null,
        public readonly array $raw = [],
    ) {
    }
}
