<?php

namespace Ijeyg\Larapayamak;

final class SmsResult
{
    /** @var array<string, mixed> */
    private array $data;

    private int $status;

    /** @param array<string, mixed> $data */
    private function __construct(array $data, int $status = 200)
    {
        $this->data = $data;
        $this->status = $status;
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return $this->data;
    }

    public function status(): int
    {
        return $this->status;
    }

    /**
     * @param  int|string|array<array-key, mixed>|null  $ids
     * @param  array<string, mixed>  $extra
     */
    public static function success($ids = [], array $extra = []): self
    {
        $result = ['success' => true] + $extra;
        $ids = array_filter((array) $ids, static function ($id) {
            return is_int($id) || (is_string($id) && $id !== '');
        });
        if ($ids !== []) {
            $result['message_ids'] = array_values($ids);
        }

        return new self($result);
    }

    /** @param mixed $message Provider errors may be structured instead of plain text. */
    public static function failure($message = null, int $status = 400): self
    {
        return new self([
            'success' => false,
            'message' => is_string($message) && $message !== '' ? $message : 'SMS gateway rejected the request.',
        ], $status);
    }

    /** @param list<int> $traces */
    public static function transportFailure(\Exception $exception, array $traces = []): self
    {
        $status = 500;
        $message = 'Could not contact SMS gateway.';
        if ($exception instanceof \UnexpectedValueException) {
            $code = $exception->getCode();
            if ($code >= 400 && $code < 500) {
                return self::failure(null, $code === 429 ? 429 : 400);
            }
            $status = 502;
            $message = 'Invalid response from SMS gateway.';
        }

        $error = ['success' => false, 'message' => $message];
        if ($traces !== []) {
            $error['trace_ids'] = $traces;
        }

        return new self($error, $status);
    }
}
