<?php

namespace Ijeyg\Larapayamak\Tests\Unit\Gateways;

use Ijeyg\Larapayamak\Gateways\NikSms;
use Ijeyg\Larapayamak\Services\HttpClientService;
use Ijeyg\Larapayamak\Tests\TestCase;
use Illuminate\Http\Client\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Http;

class NikSmsTest extends TestCase
{
    public function test_sends_a_simple_message_successfully(): void
    {
        $mockHttpClient = $this->createMock(HttpClientService::class);
        $mockHttpClient->expects($this->once())->method('connectViaPost')
            ->willReturn(['status' => 'ok']);

        $gateway = new NikSms('test_username', 'test_line', 'test_password');
        $gateway->setHttpClient($mockHttpClient);

        $response = $gateway->sendSimpleMessage('1234567890', 'Test message');

        $responseData = $response->getData(true);
        $this->assertInstanceOf(JsonResponse::class, $response);
        $this->assertJson($this->responseBody($response));
        $this->assertTrue($responseData['success']);
        $this->assertSame(Response::HTTP_OK, $response->status());
    }

    public function test_fails_to_send_a_simple_message(): void
    {
        $mockHttpClient = $this->createMock(HttpClientService::class);
        $mockHttpClient->expects($this->once())->method('connectViaPost')
            ->willReturn(['status' => 'error', 'error' => 'Invalid credentials']);

        $gateway = new NikSms('test_username', 'test_line', 'test_password');
        $gateway->setHttpClient($mockHttpClient);

        $response = $gateway->sendSimpleMessage('1234567890', 'Test message');

        $responseData = $response->getData(true);
        $this->assertInstanceOf(JsonResponse::class, $response);
        $this->assertJson($this->responseBody($response));
        $this->assertFalse($responseData['success']);
        $this->assertSame(Response::HTTP_BAD_REQUEST, $response->status());
    }

    public function test_handles_exceptions_properly(): void
    {
        $mockHttpClient = $this->createMock(HttpClientService::class);
        $mockHttpClient->expects($this->once())->method('connectViaPost')
            ->willThrowException(new \Exception('Connection timeout'));

        $gateway = new NikSms('test_username', 'test_line', 'test_password');
        $gateway->setHttpClient($mockHttpClient);

        $response = $gateway->sendSimpleMessage('1234567890', 'Test message');

        $responseData = $response->getData(true);
        $this->assertInstanceOf(JsonResponse::class, $response);
        $this->assertJson($this->responseBody($response));
        $this->assertFalse($responseData['success']);
        $this->assertSame('Could not contact SMS gateway.', $responseData['message']);
        $this->assertSame(Response::HTTP_INTERNAL_SERVER_ERROR, $response->status());
    }

    public function test_group_sms_sends_the_expected_payload_once(): void
    {
        Http::fake(['*' => Http::response(['Status' => 1, 'NikIds' => [12, 13]])]);
        $gateway = new NikSms('user', '30001234', 'password');
        $response = $gateway->sendSimpleMessage(['09121111111', '09122222222'], 'hello');

        $this->assertSame([12, 13], $response->getData(true)['message_ids']);
        Http::assertSentCount(1);
        Http::assertSent(function (Request $request) {
            return $request->method() === 'POST'
                && $request->url() === 'https://niksms.com/fa/PublicApi/GroupSms'
                && $request->hasHeader('Accept', 'application/json')
                && $request->data() === [
                    'username' => 'user', 'password' => 'password', 'message' => 'hello',
                    'numbers' => ['09121111111', '09122222222'], 'senderNumber' => '30001234',
                    'sendOn' => null, 'yourMessageIds' => null, 'sendType' => 1,
                ];
        });
    }
}
