<?php

namespace Ijeyg\Larapayamak\Contracts;

use Ijeyg\Larapayamak\Services\HttpClientService;

abstract class AbstractSmsProvider implements SmsProviderInterface
{
    protected HttpClientService $httpClientService;

    public function setHttpClient(HttpClientService $httpClientService): void
    {
        $this->httpClientService = $httpClientService;
    }

    protected function httpClient(): HttpClientService
    {
        return $this->httpClientService ??= app(HttpClientService::class);
    }

    /** @param array<array-key, mixed> $values */
    protected function filledValues(array $values): bool
    {
        foreach ($values as $value) {
            if ((! is_string($value) && ! is_int($value) && ! is_float($value)) || trim((string) $value) === '') {
                return false;
            }
        }

        return true;
    }
}
