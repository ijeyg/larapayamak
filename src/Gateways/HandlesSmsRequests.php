<?php

namespace Ijeyg\Larapayamak\Gateways;

use Ijeyg\Larapayamak\SmsResult;
use Illuminate\Http\JsonResponse;

trait HandlesSmsRequests
{
    public function sendSimpleMessage($phoneNumber, $message): JsonResponse
    {
        $numbers = is_array($phoneNumber) ? $phoneNumber : [$phoneNumber];
        $recipients = [];
        foreach ($numbers as $number) {
            $recipient = $this->normalizeRecipient($number);
            if ($recipient === null) {
                return $this->json(SmsResult::failure('Invalid SMS recipient.'));
            }
            $recipients[] = $recipient;
        }
        if ($recipients === [] || ! $this->filledValues([$message])) {
            return $this->json(SmsResult::failure('Invalid SMS recipients or message.'));
        }

        return $this->json($this->sendText(is_array($phoneNumber) ? $recipients : $recipients[0], (string) $message));
    }

    /** @param mixed $parameters Invalid input returns a validation error before any request. */
    public function sendPatternMessage($phoneNumber, $pattern, $parameters): JsonResponse
    {
        $recipient = $this->normalizeRecipient($phoneNumber);
        if ($recipient === null || ! $this->filledValues([$pattern])
            || ! is_array($parameters) || ! $this->filledValues($parameters)) {
            return $this->json(SmsResult::failure('Invalid SMS recipient, pattern or parameters.'));
        }

        return $this->json($this->sendTemplate($recipient, $pattern, $parameters));
    }

    /** @param mixed $number Reject non-scalar input before conversion. */
    private function normalizeRecipient($number): ?string
    {
        if (! is_string($number) && ! is_int($number)) {
            return null;
        }

        $number = strtr(trim((string) $number), [
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        ]);
        if (preg_match('/^(?:(?:\+|00)?98)?(9[0-9]{9})$/D', $number, $matches)) {
            return '0'.$matches[1];
        }

        return preg_match('/^\+?[0-9]{10,15}$/D', $number) ? $number : null;
    }

    /** @param mixed $response A custom HTTP client may return a non-array response. */
    private function hasResponseKey($response, string $key): bool
    {
        return is_array($response) && array_key_exists($key, $response);
    }

    private function json(SmsResult $result): JsonResponse
    {
        return new JsonResponse($result->toArray(), $result->status());
    }

    /** @param string|non-empty-list<string> $numbers */
    abstract protected function sendText($numbers, string $message): SmsResult;

    /**
     * @param  string|int  $pattern
     * @param  array<array-key, string|int|float>  $parameters
     */
    abstract protected function sendTemplate(string $phoneNumber, $pattern, array $parameters): SmsResult;
}
