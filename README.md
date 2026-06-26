# dcb-kit

A small, framework-agnostic toolkit for **direct carrier billing (DCB)** in PHP —
the part that's the same across every carrier: one gateway interface, **normalized
callback events**, idempotent charging, and signature verification. Zero runtime
dependencies.

I built and ran **20+ carrier-billing integrations across ~10 countries** on a
production platform (subscriptions, one-off charges, and millions of async
billing callbacks). The carriers were all different — different APIs, different
notification formats, different quirks — but the *shape* of the problem was
always the same. `dcb-kit` is that shape, distilled. It is **not** any carrier's
proprietary integration (those stay under NDA where they belong); it's the
scaffolding you hang your own adapters on.

## Install

```bash
composer require gardi/dcb-kit
```

## The idea

A carrier integration always comes down to a few operations — subscribe a number,
charge it, cancel — plus a stream of **async notifications** (activated, renewed,
charged, out of balance, unsubscribed). Every carrier names these differently;
`dcb-kit` normalizes them to one enum so the rest of your app never cares which
carrier it's talking to:

```
Subscribed · Renewed · Charged · InsufficientBalance · Unsubscribed · Failed · Unknown
```

## Write a carrier

Implement one interface per carrier:

```php
use Gardi\DcbKit\Contracts\CarrierGateway;
use Gardi\DcbKit\Callbacks\{CallbackEvent, CallbackType};
use Gardi\DcbKit\Results\{ChargeResult, SubscriptionResult};
use Gardi\DcbKit\{Money, Support\Signature};

final class AcmeTelecom implements CarrierGateway
{
    public function __construct(private string $apiKey, private string $secret) {}

    public function name(): string { return 'acme'; }

    public function subscribe(string $msisdn, string $plan): SubscriptionResult { /* call carrier */ }

    public function charge(string $msisdn, Money $amount, string $reference): ChargeResult { /* ... */ }

    public function unsubscribe(string $msisdn, string $subscriptionId): void { /* ... */ }

    public function parseCallback(array $payload): CallbackEvent
    {
        $type = match ($payload['event']) {
            'SUB_OK'  => CallbackType::Subscribed,
            'BILL_OK' => CallbackType::Charged,
            'NO_FUND' => CallbackType::InsufficientBalance,
            default   => CallbackType::Unknown,
        };

        return new CallbackEvent($type, $payload['msisdn'], raw: $payload);
    }

    public function verifyCallback(array $payload, string $signature): bool
    {
        return Signature::verify(json_encode($payload), $signature, $this->secret);
    }
}
```

## Use it

Register your carriers and resolve them by name:

```php
use Gardi\DcbKit\{CarrierManager, Money};

$carriers = new CarrierManager();
$carriers->extend('acme', fn () => new AcmeTelecom($apiKey, $secret)); // lazy

$gateway = $carriers->gateway('acme');

// $reference is your idempotency key — never charge the same one twice.
$result = $gateway->charge('9647501234567', Money::of(500, 'IQD'), 'order-42');

// In your webhook controller:
if ($gateway->verifyCallback($payload, $signature)) {
    $event = $gateway->parseCallback($payload);
    if ($event->isSuccessful()) {
        // mark the subscription/charge as confirmed
    }
}
```

See [`tests/FakeCarrier.php`](tests/FakeCarrier.php) for a complete reference gateway.

## What's in the box

- `CarrierGateway` — the per-carrier interface.
- `CarrierManager` — register/resolve carriers by name (eager or lazy).
- `CallbackEvent` / `CallbackType` — normalized async notifications.
- `Money`, `SubscriptionResult`, `ChargeResult` — small value objects.
- `Signature` — constant-time HMAC verification for callbacks.

## Limitations

Deliberately a toolkit, not a platform:

- **No carrier adapters ship with it.** Carrier APIs are proprietary and under
  contract — you write the adapter; this gives you the structure and the hard
  parts (normalization, signatures).
- **No built-in idempotency store.** You pass a `reference`; deduplicating it is
  your app's job (a unique index is usually enough).
- **No retries / queueing.** Wrap calls in your own queue/worker as needed.

## Development

```bash
composer install
composer test   # pest
```

## License

MIT — see [LICENSE](LICENSE).
