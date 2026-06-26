<?php

namespace Gardi\DcbKit;

use Gardi\DcbKit\Callbacks\CallbackEvent;
use Gardi\DcbKit\Callbacks\StatusMap;
use Gardi\DcbKit\Contracts\CarrierGateway;
use Gardi\DcbKit\Contracts\Transport;
use Gardi\DcbKit\Results\ChargeResult;
use Gardi\DcbKit\Results\SubscriptionResult;
use Gardi\DcbKit\Support\Signature;

/**
 * A configurable HTTP carrier — stand up a "normal" carrier from config alone:
 * a base URL, a Transport, a StatusMap and the field/path names. Carriers that
 * deviate extend this class and override only the methods that differ; the
 * callback normalization and signature check are inherited.
 *
 * Defaults assume a JSON API that returns `success`/`active` flags. Adjust the
 * field and path names, or override a method, when a carrier disagrees.
 */
class HttpCarrierGateway implements CarrierGateway
{
    public function __construct(
        protected readonly string $name,
        protected readonly string $baseUrl,
        protected readonly Transport $transport,
        protected readonly StatusMap $statusMap,
        protected readonly string $secret = '',
        protected readonly ?CallbackUrl $callbackUrl = null,
        protected readonly string $statusField = 'status',
        protected readonly string $msisdnField = 'msisdn',
        protected readonly string $subscriptionIdField = 'subscription_id',
        protected readonly string $transactionIdField = 'transaction_id',
        protected readonly string $subscribePath = '/subscribe',
        protected readonly string $chargePath = '/charge',
        protected readonly string $unsubscribePath = '/unsubscribe',
    ) {
    }

    public function name(): string
    {
        return $this->name;
    }

    public function subscribe(string $msisdn, string $plan): SubscriptionResult
    {
        $response = $this->transport->request('POST', $this->url($this->subscribePath), $this->withCallback([
            'msisdn' => $msisdn,
            'plan' => $plan,
        ]));

        return new SubscriptionResult(
            active: (bool) ($response['active'] ?? $response['success'] ?? false),
            subscriptionId: $this->stringOrNull($response[$this->subscriptionIdField] ?? null),
            raw: $response,
        );
    }

    public function charge(string $msisdn, Money $amount, string $reference): ChargeResult
    {
        $response = $this->transport->request('POST', $this->url($this->chargePath), $this->withCallback([
            'msisdn' => $msisdn,
            'amount' => $amount->minorUnits,
            'currency' => $amount->currency,
            'reference' => $reference,
        ]));

        return new ChargeResult(
            successful: (bool) ($response['success'] ?? false),
            transactionId: $this->stringOrNull($response[$this->transactionIdField] ?? null),
            failureReason: $this->stringOrNull($response['error'] ?? $response['reason'] ?? null),
            raw: $response,
        );
    }

    public function unsubscribe(string $msisdn, string $subscriptionId): void
    {
        $this->transport->request('POST', $this->url($this->unsubscribePath), [
            'msisdn' => $msisdn,
            'subscription_id' => $subscriptionId,
        ]);
    }

    public function parseCallback(array $payload): CallbackEvent
    {
        return new CallbackEvent(
            type: $this->statusMap->resolve((string) ($payload[$this->statusField] ?? '')),
            msisdn: (string) ($payload[$this->msisdnField] ?? ''),
            subscriptionId: $this->stringOrNull($payload[$this->subscriptionIdField] ?? null),
            transactionId: $this->stringOrNull($payload[$this->transactionIdField] ?? null),
            raw: $payload,
        );
    }

    /**
     * Verifies an HMAC over the re-encoded JSON payload. Fails closed when no
     * secret is set. If your carrier signs the raw request body (most do),
     * override this and hash the raw bytes with Signature::verify().
     */
    public function verifyCallback(array $payload, string $signature): bool
    {
        if ($this->secret === '') {
            return false;
        }

        return Signature::verify((string) json_encode($payload), $signature, $this->secret);
    }

    protected function url(string $path): string
    {
        return rtrim($this->baseUrl, '/').'/'.ltrim($path, '/');
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    protected function withCallback(array $payload): array
    {
        if ($this->callbackUrl !== null) {
            $payload['callback_url'] = (string) $this->callbackUrl;
        }

        return $payload;
    }

    private function stringOrNull(mixed $value): ?string
    {
        return $value === null ? null : (string) $value;
    }
}
