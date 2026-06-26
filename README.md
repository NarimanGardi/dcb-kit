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

## Or configure one instead of coding it

Most carriers are just a base URL + a status table. For those, skip the class —
give `HttpCarrierGateway` a `Transport` (your HTTP client), a `StatusMap`, and the
field names:

```php
use Gardi\DcbKit\{HttpCarrierGateway, CallbackUrl};
use Gardi\DcbKit\Callbacks\{StatusMap, CallbackType};
use Gardi\DcbKit\Contracts\Transport;

// 1. The HTTP seam — wrap whatever client you use (Guzzle, Laravel Http, curl).
final class GuzzleTransport implements Transport
{
    public function request(string $method, string $url, array $payload): array
    {
        // ...send it and return the decoded JSON response as an array
    }
}

// 2. Configure the carrier — no subclass needed.
$carriers->extend('acme', fn () => new HttpCarrierGateway(
    name: 'acme',
    baseUrl: $config['acme']['base_url'],        // <- your base URL
    transport: new GuzzleTransport(),
    statusMap: StatusMap::make([                  // <- this carrier's status codes
        'ACTIVATION' => CallbackType::Subscribed,
        'RENEWAL'    => CallbackType::Renewed,
        'BILL_OK'    => CallbackType::Charged,
        'NO_FUNDS'   => CallbackType::InsufficientBalance,
        'CANCEL'     => CallbackType::Unsubscribed,
    ]),
    secret: $config['acme']['secret'],
    callbackUrl: CallbackUrl::for($config['webhook_base'], 'acme'),
    statusField: 'event',                         // <- which payload key holds the status
    msisdnField: 'phone',
));
```

Carriers with unusual request/response shapes `extend HttpCarrierGateway` and
override just the method that differs — callback normalization and the signature
check are inherited.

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
- `HttpCarrierGateway` — a configurable base: stand up a carrier from a base URL +
  `StatusMap` + field names; override only the unusual bits.
- `CarrierManager` — register/resolve carriers by name (eager or lazy).
- `CallbackEvent` / `CallbackType` / `StatusMap` — normalized notifications + the
  status table that feeds them.
- `Transport` — the HTTP seam (bring your own client; keeps the kit dependency-free).
- `Money`, `SubscriptionResult`, `ChargeResult`, `CallbackUrl` — small value objects.
- `Signature` — constant-time HMAC verification for callbacks.

## Limitations

Deliberately a toolkit, not a platform:

- **No real carrier adapters ship with it.** Carrier APIs are proprietary and
  under contract. `HttpCarrierGateway` gets a standard one running from config;
  unusual ones you finish by overriding a method.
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
