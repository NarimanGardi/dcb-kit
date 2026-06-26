<?php

namespace Gardi\DcbKit\Idempotency;

use Gardi\DcbKit\Callbacks\CallbackEvent;
use Gardi\DcbKit\Contracts\CarrierGateway;
use Gardi\DcbKit\Contracts\IdempotencyStore;
use Gardi\DcbKit\Money;
use Gardi\DcbKit\Results\ChargeResult;
use Gardi\DcbKit\Results\SubscriptionResult;

/**
 * Wraps any CarrierGateway so a charge that already succeeded under a reference
 * is replayed from the store instead of charged again. Only successful charges
 * are remembered — a failed one (e.g. insufficient balance) may be retried,
 * since the situation can change.
 *
 * This guards against your own app repeating a charge it already completed. The
 * in-flight case (you charged, the response was lost, you retry) is covered by
 * the carrier's own reference-based idempotency, not by this store.
 */
final class IdempotentGateway implements CarrierGateway
{
    public function __construct(
        private readonly CarrierGateway $inner,
        private readonly IdempotencyStore $store,
    ) {
    }

    public function charge(string $msisdn, Money $amount, string $reference): ChargeResult
    {
        $seen = $this->store->get($reference);

        if ($seen !== null) {
            return $seen;
        }

        $result = $this->inner->charge($msisdn, $amount, $reference);

        if ($result->successful) {
            $this->store->put($reference, $result);
        }

        return $result;
    }

    public function name(): string
    {
        return $this->inner->name();
    }

    public function subscribe(string $msisdn, string $plan): SubscriptionResult
    {
        return $this->inner->subscribe($msisdn, $plan);
    }

    public function unsubscribe(string $msisdn, string $subscriptionId): void
    {
        $this->inner->unsubscribe($msisdn, $subscriptionId);
    }

    public function parseCallback(array $payload): CallbackEvent
    {
        return $this->inner->parseCallback($payload);
    }

    public function verifyCallback(string $rawBody, string $signature): bool
    {
        return $this->inner->verifyCallback($rawBody, $signature);
    }
}
