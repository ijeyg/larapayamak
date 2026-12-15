<?php

namespace Ijeyg\Larapayamak\Gateways;

use Ijeyg\Larapayamak\Contracts\AbstractSmsProvider;
use Ijeyg\Larapayamak\SmsResult;

class NikSms extends AbstractSmsProvider
{
    use HandlesSmsRequests;

    private string $username;

    private string $line;

    private string $password;

    private string $baseUrl = 'https://niksms.com/fa/PublicApi/';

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
        if (! $this->filledValues([$this->username, $this->password, $this->line])) {
            return SmsResult::failure('Missing NikSms credentials or sender line.');
        }
        try {
            $response = $this->httpClient()->connectViaPost($this->baseUrl.'GroupSms', [
                'username' => $this->username,
                'password' => $this->password,
                'message' => $message,
                'numbers' => (array) $numbers,
                'senderNumber' => $this->line,
                'sendOn' => null,
                'yourMessageIds' => null,
                'sendType' => 1,
            ], [
                'Accept' => 'application/json',
            ]);
        } catch (\Exception $exception) {
            return SmsResult::transportFailure($exception);
        }

        $status = $response['Status'] ?? $response['status'] ?? null;
        $warnings = $response['WarningMessages'] ?? null;
        if (! in_array($status, [1, '1', 'Successful', 'ok', 13, '13', 'Warning'], true)) {
            return SmsResult::failure($response['error'] ?? $warnings);
        }

        $extra = $warnings ? ['warnings' => $warnings] : [];
        if (isset($response['Id'])) {
            $extra['batch_id'] = $response['Id'];
        }

        return SmsResult::success($response['NikIds'] ?? $response['messageIds'] ?? $response['messageId'] ?? [], $extra);
    }

    protected function sendTemplate(string $phoneNumber, $pattern, array $parameters): SmsResult
    {
        // GroupSms accepts text. Only render templates explicitly defined by the application.
        $patterns = config('larapayamak.gateways.niksms.patterns', []);
        $template = $patterns[(string) $pattern] ?? null;
        if (! is_string($template) || trim($template) === '') {
            return SmsResult::failure('Unknown NikSms local pattern.');
        }

        preg_match_all('/\{([a-zA-Z0-9_]+)\}/', $template, $matches);
        $replacements = [];
        foreach ($matches[1] as $name) {
            if (! array_key_exists($name, $parameters)) {
                return SmsResult::failure('Missing NikSms pattern parameter.');
            }
            $replacements['{'.$name.'}'] = (string) $parameters[$name];
        }

        return $this->sendText([$phoneNumber], strtr($template, $replacements));
    }
}
