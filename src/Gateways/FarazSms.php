<?php

namespace Ijeyg\Larapayamak\Gateways;

use Ijeyg\Larapayamak\Contracts\AbstractSmsProvider;
use Ijeyg\Larapayamak\SmsResult;
use Illuminate\Support\Arr;

class FarazSms extends AbstractSmsProvider
{
    use HandlesSmsRequests;

    private const BASE_URL = 'https://api.iranpayamak.com/ws/v1/sms/';

    private string $apiKey;

    private string $line;

    /**
     * @param  string|int|null  $apiKey
     * @param  string|int|null  $line
     * @param  string|int|null  $legacy
     */
    public function __construct($apiKey = '', $line = '', ...$legacy)
    {
        // Legacy calls pass (username, password, from), positionally or by name.
        if ($legacy !== []) {
            $apiKey = config('larapayamak.gateways.farazsms.api_key', '');
            $line = $legacy['from'] ?? $legacy[0] ?? '';
        }

        $this->apiKey = trim((string) $apiKey);
        $this->line = trim((string) $line);
    }

    protected function sendText($numbers, string $message): SmsResult
    {
        return $this->send('simple', [
            'text' => $message,
            'recipients' => (array) $numbers,
        ]);
    }

    protected function sendTemplate(string $phoneNumber, $pattern, array $parameters): SmsResult
    {
        return $this->send('pattern', [
            'code' => (string) $pattern,
            'recipient' => $phoneNumber,
            'attributes' => (object) $parameters,
        ]);
    }

    /** @param array<string, mixed> $payload */
    private function send(string $endpoint, array $payload): SmsResult
    {
        if ($this->apiKey === '' || $this->line === '') {
            return SmsResult::failure('Configure FARAZSMS_API_KEY and FARAZSMS_LINE in the farazsms gateway.');
        }

        try {
            $response = $this->httpClient()->connectViaPost(self::BASE_URL.$endpoint, $payload + [
                'line_number' => $this->line,
                'number_format' => 'english',
            ], [
                'Api-Key' => $this->apiKey,
                'Accept' => 'application/json',
                'Content-Type' => 'application/json',
            ]);

            $message = $response['message'] ?? $response['messages'] ?? null;
            if (is_array($message)) {
                $message = implode(' ', Arr::flatten($message));
            }

            if (($response['status'] ?? null) !== 'success') {
                return SmsResult::failure($message);
            }

            $result = [];
            if ($endpoint === 'simple') {
                $result['message'] = $message ?: 'Message accepted';
            }
            if (! empty($response['warnings'])) {
                $result['warnings'] = $response['warnings'];
            }

            $data = $response['data'] ?? null;
            $id = is_array($data) ? ($data['id'] ?? null) : $data;

            return SmsResult::success($id, $result);
        } catch (\Exception $exception) {
            return SmsResult::transportFailure($exception);
        }
    }
}
