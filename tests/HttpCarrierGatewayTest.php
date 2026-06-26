<?php

use Gardi\DcbKit\Auth\BearerAuth;
use Gardi\DcbKit\Callbacks\CallbackType;
use Gardi\DcbKit\Callbacks\StatusMap;
use Gardi\DcbKit\CallbackUrl;
use Gardi\DcbKit\Contracts\CallbackVerifier;
use Gardi\DcbKit\HttpCarrierGateway;
use Gardi\DcbKit\Money;
use Gardi\DcbKit\Support\Signature;
use Gardi\DcbKit\Tests\FakeTransport;
use Gardi\DcbKit\Verification\HmacVerifier;
use Gardi\DcbKit\Verification\NoVerification;

function gateway(FakeTransport $transport, ?CallbackVerifier $verifier = null): HttpCarrierGateway
{
    return new HttpCarrierGateway(
        name: 'acme',
        baseUrl: 'https://api.acme.test',
        transport: $transport,
        statusMap: StatusMap::make([
            'BILL_OK' => CallbackType::Charged,
            'NO_FUNDS' => CallbackType::InsufficientBalance,
        ]),
        verifier: $verifier ?? new HmacVerifier('topsecret'),
        callbackUrl: new CallbackUrl('https://app.test/webhooks/dcb/acme'),
        statusField: 'event',
        msisdnField: 'phone',
    );
}

it('charges via the transport, hits the right URL, and maps the response', function () {
    $transport = new FakeTransport(fn () => ['success' => true, 'transaction_id' => 'txn_9']);

    $result = gateway($transport)->charge('9647501234567', Money::of(500, 'IQD'), 'ref-1');

    expect($result->successful)->toBeTrue()
        ->and($result->transactionId)->toBe('txn_9')
        ->and($transport->calls[0]['url'])->toBe('https://api.acme.test/charge')
        ->and($transport->calls[0]['payload']['amount'])->toBe(500)
        ->and($transport->calls[0]['payload']['callback_url'])->toBe('https://app.test/webhooks/dcb/acme');
});

it('maps a failed charge to a reason instead of throwing', function () {
    $transport = new FakeTransport(fn () => ['success' => false, 'reason' => 'insufficient_balance']);

    $result = gateway($transport)->charge('9647500000', Money::of(500, 'IQD'), 'ref-2');

    expect($result->successful)->toBeFalse()
        ->and($result->failureReason)->toBe('insufficient_balance');
});

it('normalizes callbacks through the status map and configured fields', function () {
    $event = gateway(new FakeTransport(fn () => []))->parseCallback(['event' => 'BILL_OK', 'phone' => '9647501234567']);

    expect($event->type)->toBe(CallbackType::Charged)
        ->and($event->msisdn)->toBe('9647501234567');
});

it('verifies a signed callback against the raw body and rejects a tampered one', function () {
    $rawBody = '{"event":"BILL_OK","phone":"x"}';
    $signature = Signature::hmac($rawBody, 'topsecret');

    expect(gateway(new FakeTransport(fn () => []))->verifyCallback($rawBody, $signature))->toBeTrue()
        ->and(gateway(new FakeTransport(fn () => []))->verifyCallback($rawBody, 'deadbeef'))->toBeFalse();
});

it('applies the configured auth strategy to outgoing requests', function () {
    $transport = new FakeTransport(fn () => ['success' => true]);

    $charger = new HttpCarrierGateway(
        name: 'acme',
        baseUrl: 'https://api.acme.test',
        transport: $transport,
        statusMap: StatusMap::make([]),
        verifier: new NoVerification(),
        auth: new BearerAuth('tok_123'),
    );

    $charger->charge('9647501234567', Money::of(100, 'IQD'), 'ref');

    expect($transport->calls[0]['headers']['Authorization'])->toBe('Bearer tok_123');
});

it('reads response and callback fields by dot path', function () {
    $transport = new FakeTransport(fn () => ['data' => ['ok' => true, 'txn' => ['id' => 'txn_42']]]);

    $nested = new HttpCarrierGateway(
        name: 'nested',
        baseUrl: 'https://api.nested.test',
        transport: $transport,
        statusMap: StatusMap::make(['BILL_OK' => CallbackType::Charged]),
        verifier: new NoVerification(),
        statusField: 'meta.event',
        successField: 'data.ok',
        transactionIdField: 'data.txn.id',
    );

    $result = $nested->charge('9647501234567', Money::of(100, 'IQD'), 'ref');
    $event = $nested->parseCallback(['meta' => ['event' => 'BILL_OK'], 'msisdn' => '964750']);

    expect($result->successful)->toBeTrue()
        ->and($result->transactionId)->toBe('txn_42')
        ->and($event->type)->toBe(CallbackType::Charged);
});
