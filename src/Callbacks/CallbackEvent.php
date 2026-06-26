<?php

namespace Gardi\DcbKit\Callbacks;

/**
 * A carrier's async notification, normalized. The raw payload is kept so you can
 * reach carrier-specific fields when you need them.
 */
final class CallbackEvent
{
    /** @param array<string, mixed> $raw */
    public function __construct(
        public readonly CallbackType $type,
        public readonly string $msisdn,
        public readonly ?string $subscriptionId = null,
        public readonly ?string $transactionId = null,
        public readonly array $raw = [],
    ) {
    }

    public function isSuccessful(): bool
    {
        return in_array(
            $this->type,
            [CallbackType::Subscribed, CallbackType::Renewed, CallbackType::Charged],
            true,
        );
    }
}
