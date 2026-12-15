<?php

namespace Ijeyg\Larapayamak\Gateways;

use Exception;
use Ijeyg\Larapayamak\Contracts\AbstractSmsProvider;
use Ijeyg\Larapayamak\SmsResult;

class Smsir extends AbstractSmsProvider
{
    use HandlesSmsRequests;

    private string $line;

    private string $token;

    private string $baseUrl = 'https://api.sms.ir/v1/';

    /**
     * @param  string|int|null  $username
     * @param  string|int|null  $line
     * @param  string|int|null  $token
     */
    // @phpstan-ignore constructor.unusedParameter (Keep $username for callers using named arguments.)
    public function __construct($username, $line, $token)
    {
        $this->line = (string) $line;
        $this->token = (string) $token;
    }

    protected function sendText($numbers, string $message): SmsResult
    {
        if (! ctype_digit($this->line) || (int) $this->line <= 0) {
            return SmsResult::failure('Invalid SMS recipients, message or sender line.');
        }

        return $this->send('bulk', [
            'lineNumber' => (int) $this->line,
            'mobiles' => (array) $numbers,
            'messageText' => $message,
        ]);
    }

    protected function sendTemplate(string $phoneNumber, $pattern, array $parameters): SmsResult
    {
        if ($parameters === []) {
            return SmsResult::failure('Invalid SMS recipient, pattern or parameters.');
        }

        return $this->send('verify', [
            'Parameters' => $this->setParameters($parameters),
            'Mobile' => $phoneNumber,
            'TemplateId' => $pattern,
        ]);
    }

    /** @param array<string, mixed> $payload */
    private function send(string $endpoint, array $payload): SmsResult
    {
        if (! $this->filledValues([$this->token])) {
            return SmsResult::failure('Configure SMSIR_TOKEN.');
        }

        try {
            $response = $this->httpClient()->connectViaPost($this->baseUrl.'send/'.$endpoint, $payload, [
                'Accept' => 'application/json',
                'X-API-KEY' => $this->token,
            ]);
        } catch (Exception $exception) {
            return SmsResult::transportFailure($exception);
        }

        if (($response['status'] ?? null) !== 1) {
            return SmsResult::failure($response['message'] ?? null);
        }

        return SmsResult::success($response['data']['messageIds'] ?? $response['data']['messageId'] ?? []);
    }

    /**
     * @param  array<array-key, string|int|float>  $parameters
     * @return list<array{Name: string|int, Value: string|int|float}>
     */
    private function setParameters(array $parameters): array
    {
        $array = [];
        foreach ($parameters as $key => $value) {
            $array[] = ['Name' => $key, 'Value' => $value];
        }

        return $array;
    }
}
