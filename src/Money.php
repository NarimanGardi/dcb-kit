<?php

namespace Gardi\DcbKit;

use InvalidArgumentException;

/**
 * An amount of money in minor units (fils, cents, …) plus an ISO-4217 currency.
 * Integer minor units avoid float rounding — important when you're reconciling
 * carrier-billed amounts.
 */
final class Money
{
    public function __construct(
        public readonly int $minorUnits,
        public readonly string $currency,
    ) {
        if ($minorUnits < 0) {
            throw new InvalidArgumentException('Amount cannot be negative.');
        }

        if (strlen($currency) !== 3) {
            throw new InvalidArgumentException('Currency must be a 3-letter ISO-4217 code.');
        }
    }

    public static function of(int $minorUnits, string $currency): self
    {
        return new self($minorUnits, strtoupper($currency));
    }

    public function equals(self $other): bool
    {
        return $this->minorUnits === $other->minorUnits && $this->currency === $other->currency;
    }

    public function __toString(): string
    {
        return "{$this->minorUnits} {$this->currency} (minor units)";
    }
}
