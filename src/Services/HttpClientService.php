<?php

namespace Ijeyg\Larapayamak\Services;

use Ijeyg\Larapayamak\Exceptions\SmsTransportException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class HttpClientService
{
    /**
     * @param  string  $url
     * @param  array<string, mixed>  $parameters
     * @param  array<string, string>  $headers
     * @return array<array-key, mixed>
     *
     * @throws SmsTransportException
     */
    public function connectViaGet($url, array $parameters = [], array $headers = [])
    {
        $client = $this->client($headers);

        return $this->decode($parameters === [] ? $client->get($url) : $client->get($url, $parameters));
    }

    /**
     * @param  string  $url
     * @param  array<string, mixed>  $parameters
     * @param  array<string, string>  $headers
     * @return array<array-key, mixed>
     *
     * @throws SmsTransportException
     */
    public function connectViaPost($url, array $parameters = [], array $headers = [])
    {
        $data = $this->decode($this->client($headers)->post($url, $parameters));

        // Providers can echo credentials in diagnostic text, even on accepted sends.
        $secret = $headers['X-API-KEY'] ?? $headers['Api-Key'] ?? $parameters['ApiKey'] ?? $parameters['password'] ?? null;
        if (is_scalar($secret) && (string) $secret !== '') {
            foreach (['message', 'messages', 'error', 'Error', 'StrRetStatus', 'warnings', 'WarningMessages'] as $field) {
                if (isset($data[$field])) {
                    $data[$field] = $this->redact($data[$field], (string) $secret);
                }
            }
        }

        return $data;
    }

    /**
     * @param  mixed  $value
     * @return mixed
     */
    private function redact($value, string $secret)
    {
        if (is_string($value)) {
            return str_replace($secret, '[redacted]', $value);
        }
        if (is_int($value) && (string) $value === $secret) {
            return '[redacted]';
        }
        if (is_array($value)) {
            $result = [];
            foreach ($value as $key => $item) {
                $key = is_string($key) ? str_replace($secret, '[redacted]', $key) : $key;
                $result[$key] = $this->redact($item, $secret);
            }

            return $result;
        }

        return $value;
    }

    /** @param array<string, string> $headers */
    private function client(array $headers): PendingRequest
    {
        return Http::withHeaders($headers)->withOptions([
            'connect_timeout' => max(1, (int) config('larapayamak.connect_timeout', 10)),
            'timeout' => max(1, (int) config('larapayamak.timeout', 30)),
            'allow_redirects' => false,
        ]);
    }

    /** @return array<array-key, mixed> */
    private function decode(Response $response): array
    {
        if (! $response->successful()) {
            throw new SmsTransportException('SMS gateway request failed.', $response->status());
        }

        $data = $response->json();
        if (! is_array($data)) {
            throw new SmsTransportException('Invalid SMS gateway response.', 502);
        }

        return $data;
    }
}
