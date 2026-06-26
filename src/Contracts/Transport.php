<?php

namespace Gardi\DcbKit\Contracts;

/**
 * The HTTP seam. dcb-kit ships no HTTP client of its own — implement this with
 * Guzzle, Laravel's Http facade, curl, whatever — so the kit stays
 * dependency-free and the gateways stay trivially testable.
 */
interface Transport
{
    /**
     * Send a request and return the decoded (associative) response body.
     *
     * @param  array<string, mixed>  $payload
     * @param  array<string, string>  $headers
     * @return array<string, mixed>
     */
    public function request(string $method, string $url, array $payload, array $headers = []): array;
}
