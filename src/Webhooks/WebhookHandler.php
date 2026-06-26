<?php

namespace Gardi\DcbKit\Webhooks;

use Gardi\DcbKit\Callbacks\CallbackEvent;
use Gardi\DcbKit\CarrierManager;
use Gardi\DcbKit\Exceptions\InvalidCallbackSignatureException;
use Gardi\DcbKit\Exceptions\MalformedCallbackException;

/**
 * Turns a raw incoming webhook into a verified, normalized CallbackEvent in one
 * call: resolve the carrier, verify the signature against the raw body, decode,
 * and parse. Assumes a JSON body (the common case); carriers that send something
 * else can call verifyCallback() + parseCallback() directly.
 */
final class WebhookHandler
{
    public function __construct(private readonly CarrierManager $carriers)
    {
    }

    /**
     * @throws \Gardi\DcbKit\Exceptions\UnknownCarrierException  no carrier by that name
     * @throws InvalidCallbackSignatureException  the signature did not verify
     * @throws MalformedCallbackException  the body was not valid JSON
     */
    public function handle(string $carrier, string $rawBody, string $signature): CallbackEvent
    {
        $gateway = $this->carriers->gateway($carrier);

        if (! $gateway->verifyCallback($rawBody, $signature)) {
            throw new InvalidCallbackSignatureException("Callback signature did not verify for carrier \"{$carrier}\".");
        }

        $payload = json_decode($rawBody, true);

        if (! is_array($payload)) {
            throw new MalformedCallbackException("Callback body for carrier \"{$carrier}\" was not valid JSON.");
        }

        return $gateway->parseCallback($payload);
    }
}
