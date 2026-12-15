<?php

namespace Ijeyg\Larapayamak\Tests\Unit;

use Ijeyg\Larapayamak\Contracts\SmsProviderInterface;
use Ijeyg\Larapayamak\Services\GatewayManager;
use Ijeyg\Larapayamak\Services\SmsService;
use Ijeyg\Larapayamak\Tests\TestCase;
use Illuminate\Http\JsonResponse;

class SmsServiceTest extends TestCase
{
    public function test_forwards_simple_message_to_gateway_provider(): void
    {
        $provider = $this->createMock(SmsProviderInterface::class);
        $provider->expects($this->once())->method('sendSimpleMessage')
            ->with('9121111111', 'hello')
            ->willReturn(new JsonResponse(['success' => true], 200));

        $gatewayManager = $this->createMock(GatewayManager::class);
        $service = new SmsService($provider, $gatewayManager);
        $response = $service->sendSimpleMessage('9121111111', 'hello');

        $this->assertTrue($response->getData(true)['success']);
    }

    public function test_forwards_pattern_message_to_gateway_provider(): void
    {
        $provider = $this->createMock(SmsProviderInterface::class);
        $provider->expects($this->once())->method('sendPatternMessage')
            ->with('9121111111', '100', ['code' => '1234'])
            ->willReturn(new JsonResponse(['success' => true], 200));

        $gatewayManager = $this->createMock(GatewayManager::class);
        $service = new SmsService($provider, $gatewayManager);
        $response = $service->sendPatternMessage('9121111111', '100', ['code' => '1234']);

        $this->assertTrue($response->getData(true)['success']);
    }

    public function test_resolves_named_gateway_from_gateway_manager(): void
    {
        $provider = $this->createMock(SmsProviderInterface::class);
        $namedProvider = $this->createMock(SmsProviderInterface::class);
        $gatewayManager = $this->createMock(GatewayManager::class);
        $gatewayManager->expects($this->once())->method('gateway')
            ->with('smsir')
            ->willReturn($namedProvider);

        $service = new SmsService($provider, $gatewayManager);

        $this->assertSame($namedProvider, $service->gateway('smsir'));
    }
}
