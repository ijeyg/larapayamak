<?php

namespace Ijeyg\Larapayamak\Services;

use Ijeyg\Larapayamak\Contracts\SmsProviderInterface;
use Ijeyg\Larapayamak\Exceptions\InvalidGatewayException;
use Ijeyg\Larapayamak\Gateways\FaraPayamak;
use Ijeyg\Larapayamak\Gateways\FarazSms;
use Ijeyg\Larapayamak\Gateways\MeliPayamak;
use Ijeyg\Larapayamak\Gateways\NikSms;
use Ijeyg\Larapayamak\Gateways\PayamResan;
use Ijeyg\Larapayamak\Gateways\Smsir;

class GatewayManager
{
    private const PROVIDERS = [
        'farapayamak' => [FaraPayamak::class, ['username', 'line', 'password']],
        'melipayamak' => [MeliPayamak::class, ['username', 'line', 'password']],
        'farazsms' => [FarazSms::class, ['api_key', 'line']],
        'niksms' => [NikSms::class, ['username', 'line', 'password']],
        'payamresan' => [PayamResan::class, ['api_token', 'line']],
        'smsir' => [Smsir::class, ['username', 'line', 'token']],
    ];

    /** @var array<string, callable(array<string, mixed>): mixed> */
    private array $extensions = [];

    /** @param callable(array<string, mixed>): SmsProviderInterface $factory */
    public function extend(string $name, callable $factory): void
    {
        $this->extensions[$name] = $factory;
    }

    public function gateway(?string $name = null): SmsProviderInterface
    {
        $gateway = $name ?? config('larapayamak.default');
        if (! is_string($gateway) || trim($gateway) === '') {
            throw new InvalidGatewayException('Missing SMS gateway name.');
        }

        $config = config("larapayamak.gateways.{$gateway}");
        if (isset($this->extensions[$gateway]) && $config === null) {
            $config = [];
        }
        if (! is_array($config)) {
            throw new InvalidGatewayException("Configuration for the gateway '{$gateway}' not found.");
        }
        if (isset($this->extensions[$gateway])) {
            $provider = ($this->extensions[$gateway])($config);
            if (! $provider instanceof SmsProviderInterface) {
                throw new InvalidGatewayException("Invalid provider for '{$gateway}'.");
            }

            return $provider;
        }
        if (! isset(self::PROVIDERS[$gateway])) {
            throw new InvalidGatewayException("Unsupported gateway '{$gateway}'.");
        }

        [$class, $keys] = self::PROVIDERS[$gateway];

        return new $class(...$this->gatewayArguments($gateway, $keys, $config));
    }

    /**
     * @param  list<string>  $keys
     * @param  array<array-key, mixed>  $config
     * @return list<int|string>
     */
    private function gatewayArguments(string $gateway, array $keys, array $config): array
    {
        $arguments = [];
        foreach ($keys as $key) {
            $value = $config[$key] ?? '';
            if (! is_string($value) && ! is_int($value)) {
                throw new InvalidGatewayException("Invalid '{$key}' configuration for '{$gateway}'.");
            }
            $arguments[] = $value;
        }

        return $arguments;
    }
}
