<?php

namespace Gardi\DcbKit\Contracts;

use Gardi\DcbKit\Callbacks\CallbackEvent;
use Gardi\DcbKit\Money;
use Gardi\DcbKit\Results\ChargeResult;
use Gardi\DcbKit\Results\SubscriptionResult;

/**
 * A single carrier's direct-billing integration. Implement one per carrier; the
 * CarrierManager resolves them by name. Keeping every carrier behind this one
 * interface is what lets the rest of your app stay carrier-agnostic.
 */
interface CarrierGateway
{
    /** Carrier key, e.g. "mtn-ghana". */
    public function name(): string;

    /** Subscribe an MSISDN (mobile number) to a recurring billing plan. */
    public function subscribe(string $msisdn, string $plan): SubscriptionResult;

    /**
     * Charge a one-off amount. `$reference` is the caller's idempotency key —
     * the same reference must never be charged twice.
     */
    public function charge(string $msisdn, Money $amount, string $reference): ChargeResult;

    /** Cancel a subscription. */
    public function unsubscribe(string $msisdn, string $subscriptionId): void;

    /**
     * Normalize a raw async carrier notification into a CallbackEvent.
     *
     * @param  array<string, mixed>  $payload
     */
    public function parseCallback(array $payload): CallbackEvent;

    /**
     * Verify an incoming callback is genuinely from the carrier (anti-spoofing).
     *
     * @param  array<string, mixed>  $payload
     */
    public function verifyCallback(array $payload, string $signature): bool;
}
