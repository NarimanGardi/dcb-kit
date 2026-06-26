<?php

namespace Gardi\DcbKit\Transport;

use Gardi\DcbKit\Contracts\Transport;
use Throwable;

/**
 * Wraps another Transport and retries transient failures with exponential
 * backoff. Safe in front of charges precisely because charge() carries a
 * `reference` the carrier dedupes on — a retried charge with the same reference
 * is not a second charge.
 *
 * Retries any Throwable by default; pass `retryOn` to scope it (e.g. retry a
 * timeout but never a 4xx). The sleeper is injectable so tests don't actually wait.
 */
final class RetryingTransport implements Transport
{
    /** @var callable(Throwable): bool */
    private $retryOn;

    /** @var callable(int): void */
    private $sleeper;

    /**
     * @param  (callable(Throwable): bool)|null  $retryOn  decide whether a failure is retryable
     * @param  (callable(int): void)|null  $sleeper  given microseconds to wait (defaults to usleep)
     */
    public function __construct(
        private readonly Transport $inner,
        private readonly int $maxAttempts = 3,
        private readonly int $baseDelayMs = 100,
        private readonly float $multiplier = 2.0,
        ?callable $retryOn = null,
        ?callable $sleeper = null,
    ) {
        $this->retryOn = $retryOn ?? static fn (Throwable $e): bool => true;
        $this->sleeper = $sleeper ?? static fn (int $microseconds) => usleep($microseconds);
    }

    public function request(string $method, string $url, array $payload, array $headers = []): array
    {
        $attempt = 0;

        while (true) {
            try {
                return $this->inner->request($method, $url, $payload, $headers);
            } catch (Throwable $e) {
                $attempt++;

                if ($attempt >= $this->maxAttempts || ! ($this->retryOn)($e)) {
                    throw $e;
                }

                ($this->sleeper)($this->backoffMicroseconds($attempt));
            }
        }
    }

    private function backoffMicroseconds(int $attempt): int
    {
        $milliseconds = $this->baseDelayMs * ($this->multiplier ** ($attempt - 1));

        return (int) round($milliseconds * 1000);
    }
}
