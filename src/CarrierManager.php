<?php

namespace Gardi\DcbKit;

use Gardi\DcbKit\Contracts\CarrierGateway;
use Gardi\DcbKit\Contracts\Transport;
use Gardi\DcbKit\Exceptions\UnknownCarrierException;

/**
 * Registry of carrier gateways, resolved by name. Register instances directly,
 * or register a factory with extend() to build them lazily (so you don't open
 * connections for carriers you never touch in a given request).
 */
final class CarrierManager
{
    /** @var array<string, callable(): CarrierGateway> */
    private array $factories = [];

    /** @var array<string, CarrierGateway> */
    private array $resolved = [];

    /**
     * Build a manager from a config array of HTTP carriers — the fully
     * declarative path, no per-carrier classes. Each entry is the config
     * HttpCarrierGateway::fromConfig() understands (base_url, statuses, auth,
     * verifier, *_field, callback_url). Gateways are built lazily, sharing the
     * one Transport you pass in.
     *
     * @param  array<string, array<string, mixed>>  $carriers
     */
    public static function fromArray(array $carriers, Transport $transport): self
    {
        $manager = new self();

        foreach ($carriers as $name => $config) {
            $manager->extend($name, fn () => HttpCarrierGateway::fromConfig($name, $config, $transport));
        }

        return $manager;
    }

    public function register(CarrierGateway $gateway): void
    {
        $this->resolved[$gateway->name()] = $gateway;
    }

    /** @param callable(): CarrierGateway $factory */
    public function extend(string $name, callable $factory): void
    {
        $this->factories[$name] = $factory;
    }

    public function gateway(string $name): CarrierGateway
    {
        if (isset($this->resolved[$name])) {
            return $this->resolved[$name];
        }

        if (isset($this->factories[$name])) {
            return $this->resolved[$name] = ($this->factories[$name])();
        }

        throw new UnknownCarrierException("No carrier registered for \"{$name}\".");
    }

    public function has(string $name): bool
    {
        return isset($this->resolved[$name]) || isset($this->factories[$name]);
    }

    /** @return list<string> */
    public function carriers(): array
    {
        return array_values(array_unique([...array_keys($this->resolved), ...array_keys($this->factories)]));
    }
}
