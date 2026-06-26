<?php

namespace Gardi\DcbKit\Contracts;

/**
 * Applies authentication to an outgoing carrier request. Carriers authenticate
 * every which way — bearer tokens, API-key headers, basic auth, query keys,
 * request signing — so it's a strategy you configure per carrier.
 */
interface Authentication
{
    /**
     * Return the (possibly modified) URL and headers for the request.
     *
     * @param  array<string, mixed>  $payload
     * @param  array<string, string>  $headers
     * @return array{url: string, headers: array<string, string>}
     */
    public function apply(string $method, string $url, array $payload, array $headers): array;
}
