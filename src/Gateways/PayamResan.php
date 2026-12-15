<?php

namespace Ijeyg\Larapayamak\Gateways;

use Ijeyg\Larapayamak\Contracts\AbstractSmsProvider;
use Ijeyg\Larapayamak\SmsResult;

class PayamResan extends AbstractSmsProvider
{
    use HandlesSmsRequests;

    private const BASE_URL = 'https://www.payam-resan.com/api/V3/';

    private string $apiKey;

    private string $line;

    /**
     * @param  string|int|null  $apiKey
     * @param  string|int|null  $line
     */
    public function __construct($apiKey, $line = 0)
    {
        $this->apiKey = trim((string) $apiKey);
        $this->line = $line === '' ? '0' : (string) $line;
    }

    protected function sendText($numbers, string $message): SmsResult
    {
        if (! $this->filledValues([$this->line]) || ! ctype_digit((string) $this->line)) {
            return SmsResult::failure('Invalid PayamResan sender line.');
        }

        $numbers = (array) $numbers;
        if (count($numbers) > 99) {
            return SmsResult::failure('PayamResan accepts at most 99 recipients per request.');
        }

        $recipients = [];
        // Keep trace IDs exactly representable by JSON clients using 64-bit floats.
        $trace = random_int(1, 9007199254740991 - count($numbers));
        foreach ($numbers as $number) {
            $recipients[] = ['Destination' => (int) $number, 'UserTraceId' => $trace++];
        }

        return $this->send('SendBulk', [
            'Text' => $message,
            'Sender' => (int) $this->line,
            'Recipients' => $recipients,
        ]);
    }

    protected function sendTemplate(string $phoneNumber, $pattern, array $parameters): SmsResult
    {
        $payload = ['TemplateKey' => (string) $pattern, 'Destination' => (int) $phoneNumber];
        foreach ($parameters as $key => $value) {
            if (! preg_match('/^p(?:[1-9]|10)$/iD', (string) $key)) {
                return SmsResult::failure('PayamResan parameters must be named p1 to p10.');
            }
            $payload[strtolower($key)] = (string) $value;
        }

        return $this->send('SendTokenSingle', $payload);
    }

    /** @param array<string, mixed> $payload */
    private function send(string $endpoint, array $payload): SmsResult
    {
        if ($this->apiKey === '') {
            return SmsResult::failure('Configure PAYAMRESAN_APITOKEN.');
        }

        $traces = array_column($payload['Recipients'] ?? [], 'UserTraceId');
        try {
            $response = $this->httpClient()->connectViaPost(
                self::BASE_URL.$endpoint, ['ApiKey' => $this->apiKey] + $payload, ['Accept' => 'application/json']
            );
        } catch (\Exception $exception) {
            return SmsResult::transportFailure($exception, $traces);
        }

        $result = $response['Result'] ?? null;
        // A legacy boolean Result is valid only without a status or reported error.
        $accepted = $this->hasResponseKey($response, 'Success')
            ? $response['Success'] === true
            : $result === true && ! isset($response['Error']) && ! isset($response['ErrorCode']);
        if (! $accepted || $result === false) {
            return SmsResult::failure($response['Error'] ?? null);
        }

        $ids = is_array($result) ? array_column($result, 'Id') : [];

        return SmsResult::success($ids, $traces ? ['trace_ids' => $traces] : []);
    }
}
