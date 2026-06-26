<?php

namespace Gardi\DcbKit\Tests;

use Gardi\DcbKit\Callbacks\CallbackEvent;
use Gardi\DcbKit\Callbacks\CallbackType;
use Gardi\DcbKit\Contracts\CarrierGateway;
use Gardi\DcbKit\Money;
use Gardi\DcbKit\Results\ChargeResult;
use Gardi\DcbKit\Results\SubscriptionResult;
use Gardi\DcbKit\Support\Signature;

/**
 * An in-memory reference gateway — the shape a real carrier adapter follows,
 * used by the tests and as a copy-paste starting point. It is NOT a real carrier
 * integration.
 */
final class FakeCarrier implements CarrierGateway
{
    public function __construct(private readonly string $secret = 'test-secret')
    {
    }

    public function name(): string
    {
        return 'fake';
    }

    public function subscribe(string $msisdn, string $plan): SubscriptionResult
    {
        return new SubscriptionResult(active: true, subscriptionId: "sub_{$msisdn}");
    }

    public function charge(string $msisdn, Money $amount, string $reference): ChargeResult
    {
        // Numbers ending in 0000 simulate an out-of-funds account.
        if (str_ends_with($msisdn, '0000')) {
            return new ChargeResult(successful: false, failureReason: 'insufficient_balance');
        }

        return new ChargeResult(successful: true, transactionId: "txn_{$reference}");
    }

    public function unsubscribe(string $msisdn, string $subscriptionId): void
    {
        // no-op for the reference gateway
    }

    public function parseCallback(array $payload): CallbackEvent
    {
        $type = match ($payload['status'] ?? null) {
            'ACTIVATION' => CallbackType::Subscribed,
            'RENEWAL' => CallbackType::Renewed,
            'CHARGE_OK' => CallbackType::Charged,
            'NO_FUNDS' => CallbackType::InsufficientBalance,
            'CANCEL' => CallbackType::Unsubscribed,
            default => CallbackType::Unknown,
        };

        return new CallbackEvent(
            type: $type,
            msisdn: (string) ($payload['msisdn'] ?? ''),
            subscriptionId: $payload['sub_id'] ?? null,
            raw: $payload,
        );
    }

    public function verifyCallback(array $payload, string $signature): bool
    {
        return Signature::verify((string) json_encode($payload), $signature, $this->secret);
    }
}
