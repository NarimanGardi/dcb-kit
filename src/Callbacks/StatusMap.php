<?php

namespace Gardi\DcbKit\Callbacks;

/**
 * A declarative map from a carrier's own status codes to normalized
 * CallbackTypes. This is the "config" most carriers need — no code, just a table.
 * Anything not in the map resolves to CallbackType::Unknown.
 */
final class StatusMap
{
    /** @param array<string, CallbackType> $map */
    private function __construct(private readonly array $map)
    {
    }

    /** @param array<string, CallbackType> $map */
    public static function make(array $map): self
    {
        return new self($map);
    }

    public function resolve(string $code): CallbackType
    {
        return $this->map[$code] ?? CallbackType::Unknown;
    }

    public function has(string $code): bool
    {
        return isset($this->map[$code]);
    }
}
