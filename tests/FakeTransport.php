<?php

namespace Gardi\DcbKit\Tests;

use Gardi\DcbKit\Contracts\Transport;

/** A Transport that records calls and returns whatever the handler decides. */
final class FakeTransport implements Transport
{
    /** @var list<array{method: string, url: string, payload: array<string, mixed>, headers: array<string, string>}> */
    public array $calls = [];

    /** @param callable(string, string, array<string, mixed>, array<string, string>): array<string, mixed> $handler */
    public function __construct(private $handler)
    {
    }

    public function request(string $method, string $url, array $payload, array $headers = []): array
    {
        $this->calls[] = ['method' => $method, 'url' => $url, 'payload' => $payload, 'headers' => $headers];

        return ($this->handler)($method, $url, $payload, $headers);
    }
}
