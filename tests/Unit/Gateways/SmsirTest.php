<?php

namespace Ijeyg\Larapayamak\Tests\Unit\Gateways;

use Ijeyg\Larapayamak\Gateways\Smsir;
use Ijeyg\Larapayamak\Services\HttpClientService;
use Ijeyg\Larapayamak\Tests\TestCase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

class SmsirTest extends TestCase
{
    public function test_sends_a_simple_message_successfully(): void
    {
        $mockHttpClient = $this->createMock(HttpClientService::class);
        $mockHttpClient->expects($this->once())->method('connectViaPost')
            ->willReturn(['status' => 1]);

        $smsir = new Smsir('test_username', '30001234', 'test_token');
        $smsir->setHttpClient($mockHttpClient);

        $response = $smsir->sendSimpleMessage('1234567890', 'Test message');
        $responseData = $response->getData(true);

        $this->assertJson($this->responseBody($response));
        $this->assertTrue($responseData['success']);
        $this->assertSame(200, $response->status());
    }

    public function test_fails_to_send_a_simple_message(): void
    {
        $mockHttpClient = $this->createMock(HttpClientService::class);
        $mockHttpClient->expects($this->once())->method('connectViaPost')
            ->willReturn(['status' => 10]);

        $smsir = new Smsir('test_username', '30001234', 'test_token');
        $smsir->setHttpClient($mockHttpClient);

        $response = $smsir->sendSimpleMessage('1234567890', 'Test message');
        $responseData = $response->getData(true);

        $this->assertJson($this->responseBody($response));
        $this->assertFalse($responseData['success']);
        $this->assertSame(400, $response->status());
    }

    public function test_sends_a_pattern_message_successfully(): void
    {
        $mockHttpClient = $this->createMock(HttpClientService::class);
        $mockHttpClient->expects($this->once())->method('connectViaPost')
            ->willReturn(['status' => 1]);

        $parameters = ['name' => 'John Doe'];
        $smsir = new Smsir('test_username', '30001234', 'test_token');
        $smsir->setHttpClient($mockHttpClient);

        $response = $smsir->sendPatternMessage('1234567890', '13334', $parameters);
        $responseData = $response->getData(true);

        $this->assertJson($this->responseBody($response));
        $this->assertTrue($responseData['success']);
        $this->assertSame(200, $response->status());
    }

    public function test_fails_to_send_a_pattern_message(): void
    {
        $mockHttpClient = $this->createMock(HttpClientService::class);
        $mockHttpClient->expects($this->once())->method('connectViaPost')
            ->willReturn(['status' => 10]);

        $parameters = ['name' => 'John Doe'];
        $smsir = new Smsir('test_username', '30001234', 'test_token');
        $smsir->setHttpClient($mockHttpClient);

        $response = $smsir->sendPatternMessage('1234567890', '13334', $parameters);
        $responseData = $response->getData(true);

        $this->assertJson($this->responseBody($response));
        $this->assertFalse($responseData['success']);
        $this->assertSame(400, $response->status());
    }

    public function test_posts_verify_parameters_and_token_without_query_string(): void
    {
        Http::fake(['*' => Http::response(['status' => 1, 'data' => ['messageId' => 42]])]);
        $gateway = new Smsir('user', '30001234', 'token');
        $response = $gateway->sendPatternMessage('09121111111', 13334, ['name' => 'Sam', 'code' => '0123']);

        $this->assertSame([42], $response->getData(true)['message_ids']);
        Http::assertSentCount(1);
        Http::assertSent(function (Request $request) {
            return $request->method() === 'POST'
                && $request->url() === 'https://api.sms.ir/v1/send/verify'
                && $request->hasHeader('X-API-KEY', 'token')
                && $request->data() === [
                    'Parameters' => [
                        ['Name' => 'name', 'Value' => 'Sam'],
                        ['Name' => 'code', 'Value' => '0123'],
                    ],
                    'Mobile' => '09121111111',
                    'TemplateId' => 13334,
                ];
        });
    }
}
