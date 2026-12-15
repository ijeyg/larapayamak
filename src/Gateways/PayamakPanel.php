<?php

namespace Ijeyg\Larapayamak\Gateways;

use Ijeyg\Larapayamak\Contracts\AbstractSmsProvider;
use Ijeyg\Larapayamak\SmsResult;

abstract class PayamakPanel extends AbstractSmsProvider
{
    use HandlesSmsRequests;

    private const BASE_URL = 'https://rest.payamak-panel.com/api/SendSMS/';

    private string $username;

    private string $line;

    private string $password;

    /**
     * @param  string|int|null  $username
     * @param  string|int|null  $line
     * @param  string|int|null  $password
     */
    public function __construct($username, $line, $password)
    {
        $this->username = (string) $username;
        $this->line = (string) $line;
        $this->password = (string) $password;
    }

    protected function sendText($numbers, string $message): SmsResult
    {
        if (! $this->filledValues([$this->line])) {
            return SmsResult::failure('Invalid SMS recipients, message or sender line.');
        }

        return $this->send('SendSMS', [
            'from' => $this->line,
            'to' => $numbers,
            'text' => $message,
            'isflash' => 'false',
        ]);
    }

    protected function sendTemplate(string $phoneNumber, $pattern, array $parameters): SmsResult
    {
        if ($parameters === []) {
            return SmsResult::failure('Invalid SMS recipient, pattern or parameters.');
        }

        return $this->send('BaseServiceNumber', [
            'to' => $phoneNumber,
            'bodyId' => $pattern,
            'text' => $this->setParameters($parameters),
        ]);
    }

    /** @param array<array-key, string|int|float> $parameters */
    protected function setParameters(array $parameters): string
    {
        return implode(';', $parameters);
    }

    /** @param array<string, mixed> $payload */
    private function send(string $endpoint, array $payload): SmsResult
    {
        if (! $this->filledValues([$this->username, $this->password])) {
            return SmsResult::failure('Missing SMS gateway credentials.');
        }

        try {
            $response = $this->httpClient()->connectViaPost(self::BASE_URL.$endpoint, [
                'username' => $this->username,
                'password' => $this->password,
            ] + $payload, ['Accept' => 'application/json']);
        } catch (\Exception $exception) {
            return SmsResult::transportFailure($exception);
        }

        $status = $this->hasResponseKey($response, 'RetStatus')
            ? $response['RetStatus']
            : ($response['ReturnValue'] ?? null);
        if (! in_array($status, [1, '1'], true)) {
            return SmsResult::failure($response['StrRetStatus'] ?? null);
        }

        return SmsResult::success($response['Value'] ?? []);
    }
}
