<?php

namespace Gardi\DcbKit;

use Gardi\DcbKit\Auth\ApiKeyAuth;
use Gardi\DcbKit\Auth\BasicAuth;
use Gardi\DcbKit\Auth\BearerAuth;
use Gardi\DcbKit\Auth\NoAuth;
use Gardi\DcbKit\Auth\QueryKeyAuth;
use Gardi\DcbKit\Callbacks\CallbackEvent;
use Gardi\DcbKit\Callbacks\CallbackType;
use Gardi\DcbKit\Callbacks\StatusMap;
use Gardi\DcbKit\Contracts\Authentication;
use Gardi\DcbKit\Contracts\CallbackVerifier;
use Gardi\DcbKit\Contracts\CarrierGateway;
use Gardi\DcbKit\Contracts\Transport;
use Gardi\DcbKit\Results\ChargeResult;
use Gardi\DcbKit\Results\SubscriptionResult;
use Gardi\DcbKit\Support\Arr;
use Gardi\DcbKit\Verification\HmacVerifier;
use Gardi\DcbKit\Verification\NoVerification;

/**
 * A configurable HTTP carrier. Stand up a "normal" carrier from config alone — a
 * base URL, a Transport, a StatusMap, an auth strategy, a callback verifier and
 * (dot-path) field names. Carriers that deviate extend this class and override
 * only what differs. Field names accept dot paths, e.g. "data.transaction.id".
 */
class HttpCarrierGateway implements CarrierGateway
{
    public function __construct(
        protected readonly string $name,
        protected readonly string $baseUrl,
        protected readonly Transport $transport,
        protected readonly StatusMap $statusMap,
        protected readonly CallbackVerifier $verifier,
        protected readonly Authentication $auth = new NoAuth(),
        protected readonly ?CallbackUrl $callbackUrl = null,
        protected readonly string $statusField = 'status',
        protected readonly string $msisdnField = 'msisdn',
        protected readonly string $subscriptionIdField = 'subscription_id',
        protected readonly string $transactionIdField = 'transaction_id',
        protected readonly string $successField = 'success',
        protected readonly string $subscribePath = '/subscribe',
        protected readonly string $chargePath = '/charge',
        protected readonly string $unsubscribePath = '/unsubscribe',
    ) {
    }

    /**
     * Build a gateway from a plain config array (see CarrierManager::fromArray).
     *
     * @param  array<string, mixed>  $config
     */
    public static function fromConfig(string $name, array $config, Transport $transport): self
    {
        return new self(
            name: $name,
            baseUrl: (string) $config['base_url'],
            transport: $transport,
            statusMap: StatusMap::make(self::mapStatuses($config['statuses'] ?? [])),
            verifier: self::makeVerifier($config['verifier'] ?? ['type' => 'none']),
            auth: self::makeAuth($config['auth'] ?? ['type' => 'none']),
            callbackUrl: isset($config['callback_url']) ? new CallbackUrl((string) $config['callback_url']) : null,
            statusField: $config['status_field'] ?? 'status',
            msisdnField: $config['msisdn_field'] ?? 'msisdn',
            subscriptionIdField: $config['subscription_id_field'] ?? 'subscription_id',
            transactionIdField: $config['transaction_id_field'] ?? 'transaction_id',
            successField: $config['success_field'] ?? 'success',
        );
    }

    public function name(): string
    {
        return $this->name;
    }

    public function subscribe(string $msisdn, string $plan): SubscriptionResult
    {
        $response = $this->send('POST', $this->subscribePath, $this->withCallback([
            'msisdn' => $msisdn,
            'plan' => $plan,
        ]));

        return new SubscriptionResult(
            active: (bool) Arr::get($response, $this->successField, false),
            subscriptionId: $this->stringOrNull(Arr::get($response, $this->subscriptionIdField)),
            raw: $response,
        );
    }

    public function charge(string $msisdn, Money $amount, string $reference): ChargeResult
    {
        $response = $this->send('POST', $this->chargePath, $this->withCallback([
            'msisdn' => $msisdn,
            'amount' => $amount->minorUnits,
            'currency' => $amount->currency,
            'reference' => $reference,
        ]));

        return new ChargeResult(
            successful: (bool) Arr::get($response, $this->successField, false),
            transactionId: $this->stringOrNull(Arr::get($response, $this->transactionIdField)),
            failureReason: $this->stringOrNull(Arr::get($response, 'error') ?? Arr::get($response, 'reason')),
            raw: $response,
        );
    }

    public function unsubscribe(string $msisdn, string $subscriptionId): void
    {
        $this->send('POST', $this->unsubscribePath, ['msisdn' => $msisdn, 'subscription_id' => $subscriptionId]);
    }

    public function parseCallback(array $payload): CallbackEvent
    {
        return new CallbackEvent(
            type: $this->statusMap->resolve((string) (Arr::get($payload, $this->statusField) ?? '')),
            msisdn: (string) (Arr::get($payload, $this->msisdnField) ?? ''),
            subscriptionId: $this->stringOrNull(Arr::get($payload, $this->subscriptionIdField)),
            transactionId: $this->stringOrNull(Arr::get($payload, $this->transactionIdField)),
            raw: $payload,
        );
    }

    public function verifyCallback(string $rawBody, string $signature): bool
    {
        return $this->verifier->verify($rawBody, $signature);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    protected function send(string $method, string $path, array $payload): array
    {
        $prepared = $this->auth->apply($method, $this->url($path), $payload, []);

        return $this->transport->request($method, $prepared['url'], $payload, $prepared['headers']);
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

    /**
     * @param  array<string, CallbackType|string>  $statuses
     * @return array<string, CallbackType>
     */
    private static function mapStatuses(array $statuses): array
    {
        $map = [];

        foreach ($statuses as $code => $type) {
            $map[$code] = $type instanceof CallbackType ? $type : CallbackType::from($type);
        }

        return $map;
    }

    /** @param array<string, mixed> $config */
    private static function makeAuth(array $config): Authentication
    {
        return match ($config['type'] ?? 'none') {
            'bearer' => new BearerAuth((string) $config['token']),
            'api_key' => new ApiKeyAuth((string) $config['key'], $config['header'] ?? 'X-API-Key'),
            'basic' => new BasicAuth((string) $config['username'], (string) $config['password']),
            'query' => new QueryKeyAuth((string) $config['key'], $config['param'] ?? 'api_key'),
            default => new NoAuth(),
        };
    }

    /** @param array<string, mixed> $config */
    private static function makeVerifier(array $config): CallbackVerifier
    {
        return match ($config['type'] ?? 'none') {
            'hmac' => new HmacVerifier((string) $config['secret'], $config['algo'] ?? 'sha256'),
            default => new NoVerification(),
        };
    }
}
