<?php

namespace Ijeyg\Larapayamak\Contracts;

use Illuminate\Http\JsonResponse;

interface SmsProviderInterface
{
    /**
     * @param  string|int|array<array-key, string|int>  $phoneNumber
     * @param  string|int|float  $message
     */
    public function sendSimpleMessage($phoneNumber, $message): JsonResponse;

    /**
     * @param  string|int  $phoneNumber
     * @param  string|int  $pattern
     * @param  array<array-key, string|int|float>  $parameters
     */
    public function sendPatternMessage($phoneNumber, $pattern, $parameters): JsonResponse;
}
