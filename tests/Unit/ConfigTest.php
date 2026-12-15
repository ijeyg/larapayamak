<?php

namespace Ijeyg\Larapayamak\Tests\Unit;

use Ijeyg\Larapayamak\Exceptions\InvalidGatewayException;
use Ijeyg\Larapayamak\Services\SmsService;
use Ijeyg\Larapayamak\Tests\TestCase;
use Illuminate\Support\Facades\Config;

class ConfigTest extends TestCase
{
    public function test_invalid_configuration(): void
    {
        Config::set('larapayamak.default', null);
        $this->expectException(InvalidGatewayException::class);
        $this->expectExceptionMessage('Missing SMS gateway name.');
        $smsService = app(SmsService::class);
        $smsService->sendSimpleMessage('1234567890', 'Test message');
    }
}
