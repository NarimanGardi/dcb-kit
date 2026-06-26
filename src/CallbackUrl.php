<?php

namespace Gardi\DcbKit;

use InvalidArgumentException;
use Stringable;

/**
 * The URL a carrier should POST async notifications to. Validated on
 * construction, and easy to derive per-carrier from a single webhook base.
 */
final class CallbackUrl implements Stringable
{
    public function __construct(public readonly string $url)
    {
        if (filter_var($url, FILTER_VALIDATE_URL) === false) {
            throw new InvalidArgumentException("Invalid callback URL: {$url}");
        }
    }

    /**
     * Build a per-carrier URL from a base and carrier name, e.g.
     * CallbackUrl::for('https://app.test/webhooks/dcb', 'mtn-gh')
     *   => https://app.test/webhooks/dcb/mtn-gh
     */
    public static function for(string $base, string $carrier): self
    {
        return new self(rtrim($base, '/').'/'.trim($carrier, '/'));
    }

    public function __toString(): string
    {
        return $this->url;
    }
}
