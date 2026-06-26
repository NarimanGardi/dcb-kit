<?php

use Gardi\DcbKit\Callbacks\CallbackType;
use Gardi\DcbKit\CarrierManager;
use Gardi\DcbKit\Exceptions\InvalidCallbackSignatureException;
use Gardi\DcbKit\Exceptions\MalformedCallbackException;
use Gardi\DcbKit\Exceptions\UnknownCarrierException;
use Gardi\DcbKit\Support\Signature;
use Gardi\DcbKit\Tests\FakeCarrier;
use Gardi\DcbKit\Webhooks\WebhookHandler;

function webhookManager(): CarrierManager
{
    $manager = new CarrierManager();
    $manager->register(new FakeCarrier('webhook-secret'));

    return $manager;
}

it('verifies and normalizes a webhook in one call', function () {
    $handler = new WebhookHandler(webhookManager());
    $rawBody = (string) json_encode(['status' => 'CHARGE_OK', 'msisdn' => '964750']);
    $signature = Signature::hmac($rawBody, 'webhook-secret');

    $event = $handler->handle('fake', $rawBody, $signature);

    expect($event->type)->toBe(CallbackType::Charged)
        ->and($event->msisdn)->toBe('964750');
});

it('rejects a bad signature', function () {
    $handler = new WebhookHandler(webhookManager());

    expect(fn () => $handler->handle('fake', '{"status":"CHARGE_OK"}', 'wrong'))
        ->toThrow(InvalidCallbackSignatureException::class);
});

it('rejects a malformed (non-JSON) body even when the signature matches', function () {
    $handler = new WebhookHandler(webhookManager());
    $rawBody = 'not json';
    $signature = Signature::hmac($rawBody, 'webhook-secret');

    expect(fn () => $handler->handle('fake', $rawBody, $signature))
        ->toThrow(MalformedCallbackException::class);
});

it('throws for an unknown carrier', function () {
    $handler = new WebhookHandler(webhookManager());

    expect(fn () => $handler->handle('nope', '{}', ''))
        ->toThrow(UnknownCarrierException::class);
});
