<?php

namespace Ijeyg\Larapayamak\Facades;

use Ijeyg\Larapayamak\Services\SmsService;
use Illuminate\Support\Facades\Facade;

/**
 * @method static \Illuminate\Http\JsonResponse sendSimpleMessage(string|int|array<array-key, string|int> $phoneNumber, string|int|float $message)
 * @method static \Illuminate\Http\JsonResponse sendPatternMessage(string|int $phoneNumber, string|int $pattern, array<array-key, string|int|float> $parameters)
 * @method static \Ijeyg\Larapayamak\Contracts\SmsProviderInterface gateway(string $name)
 *
 * @see SmsService
 */
class Larapayamak extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return 'larapayamak';
    }
}
