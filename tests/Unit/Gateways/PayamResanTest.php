<?php

namespace Ijeyg\Larapayamak\Tests\Unit\Gateways;

use Ijeyg\Larapayamak\Gateways\PayamResan;
use Ijeyg\Larapayamak\Services\HttpClientService;
use Ijeyg\Larapayamak\Tests\TestCase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Http;

class PayamResanTest extends TestCase
{
    public function test_sends_a_simple_message_successfully(): void
    {
        $mockHttpClient = $this->createMock(HttpClientService::class);
        $mockHttpClient->expects($this->once())->method('connectViaPost')
            ->willReturn(['Result' => true]);

        $smsProvider = new PayamResan('test_api_key');
        $smsProvider->setHttpClient($mockHttpClient);

        $response = $smsProvider->sendSimpleMessage('9121111111', 'Test Message');
        $responseData = $response->getData(true);

        $this->assertInstanceOf(JsonResponse::class, $response);
        $this->assertTrue($responseData['success']);
        $this->assertSame(200, $response->status());
    }

    public function test_fails_to_send_a_simple_message(): void
    {
        $mockHttpClient = $this->createMock(HttpClientService::class);
        $mockHttpClient->expects($this->once())->method('connectViaPost')
            ->willReturn([]);

        $smsProvider = new PayamResan('test_api_key');
        $smsProvider->setHttpClient($mockHttpClient);

        $response = $smsProvider->sendSimpleMessage('9121111111', 'Test Message');
        $responseData = $response->getData(true);

        $this->assertInstanceOf(JsonResponse::class, $response);
        $this->assertFalse($responseData['success']);
        $this->assertSame(400, $response->status());
    }

    public function test_sends_a_pattern_message_successfully(): void
    {
        $mockHttpClient = $this->createMock(HttpClientService::class);
        $mockHttpClient->expects($this->once())->method('connectViaPost')
            ->willReturn(['Result' => true]);

        $smsProvider = new PayamResan('test_api_key');
        $smsProvider->setHttpClient($mockHttpClient);

        $response = $smsProvider->sendPatternMessage('9121111111', '1234', ['p1' => 'value1', 'p2' => 'value2']);
        $responseData = $response->getData(true);

        $this->assertInstanceOf(JsonResponse::class, $response);
        $this->assertTrue($responseData['success']);
        $this->assertSame(200, $response->status());
    }

    public function test_fails_to_send_a_pattern_message(): void
    {
        $mockHttpClient = $this->createMock(HttpClientService::class);
        $mockHttpClient->expects($this->once())->method('connectViaPost')
            ->willReturn([]);

        $smsProvider = new PayamResan('test_api_key');
        $smsProvider->setHttpClient($mockHttpClient);

        $response = $smsProvider->sendPatternMessage('9121111111', '1234', ['p1' => 'value1', 'p2' => 'value2']);
        $responseData = $response->getData(true);

        $this->assertInstanceOf(JsonResponse::class, $response);
        $this->assertFalse($responseData['success']);
        $this->assertSame(400, $response->status());
    }

    public function test_handles_exceptions_in_simple_message(): void
    {
        $mockHttpClient = $this->createMock(HttpClientService::class);
        $mockHttpClient->expects($this->once())->method('connectViaPost')
            ->willThrowException(new \Exception('Transport error'));

        $smsProvider = new PayamResan('test_api_key');
        $smsProvider->setHttpClient($mockHttpClient);

        $response = $smsProvider->sendSimpleMessage('9121111111', 'Test Message');
        $responseData = $response->getData(true);

        $this->assertFalse($responseData['success']);
        $this->assertSame('Could not contact SMS gateway.', $responseData['message']);
        $this->assertSame(500, $response->status());
    }

    public function test_handles_exceptions_in_pattern_message(): void
    {
        $mockHttpClient = $this->createMock(HttpClientService::class);
        $mockHttpClient->expects($this->once())->method('connectViaPost')
            ->willThrowException(new \Exception('Transport error'));

        $smsProvider = new PayamResan('test_api_key');
        $smsProvider->setHttpClient($mockHttpClient);

        $response = $smsProvider->sendPatternMessage('9121111111', '1234', ['p1' => 'value1']);
        $responseData = $response->getData(true);

        $this->assertFalse($responseData['success']);
        $this->assertSame('Could not contact SMS gateway.', $responseData['message']);
        $this->assertSame(500, $response->status());
    }

    public function test_payamresan_sends_template_fields_in_json_and_uses_success_flag(): void
    {
        Http::fakeSequence()
            ->push(['Success' => true, 'Result' => [['Id' => 123]]])
            ->push(['Success' => false, 'Result' => [], 'Error' => 'Rejected'])
            ->push(['Result' => false]);

        $gateway = new PayamResan('dummy-key');
        $response = $gateway->sendPatternMessage('09121111111', 'signup', ['p1' => '0123']);
        $this->assertSame([123], $response->getData(true)['message_ids']);
        Http::assertSent(function ($request) {
            return $request->method() === 'POST'
                && $request->url() === 'https://www.payam-resan.com/api/V3/SendTokenSingle'
                && $request->data() === [
                    'ApiKey' => 'dummy-key', 'TemplateKey' => 'signup', 'Destination' => 9121111111, 'p1' => '0123',
                ];
        });
        $this->assertFalse($gateway->sendPatternMessage('09121111111', 'signup', [])->getData(true)['success']);
        $this->assertFalse($gateway->sendSimpleMessage('09121111111', 'test')->getData(true)['success']);
        $this->assertFalse($gateway->sendPatternMessage('09121111111', 'signup', ['Destination' => 'other'])->getData(true)['success']);
        Http::assertSentCount(3);
    }

    public function test_payamresan_preserves_the_order_of_unique_bulk_tracking_ids(): void
    {
        Http::fake(['*' => Http::response(['Success' => true, 'Result' => [['Id' => 42], ['Id' => 43]]])]);
        $gateway = new PayamResan('dummy-key', '30001234');
        $result = $gateway->sendSimpleMessage([2 => '09121111111', 5 => '09122222222'], 'hello')->getData(true);

        $this->assertSame([42, 43], $result['message_ids']);
        $this->assertCount(2, array_unique($result['trace_ids']));
        Http::assertSent(function ($request) use ($result) {
            return $request->method() === 'POST'
                && $request->url() === 'https://www.payam-resan.com/api/V3/SendBulk'
                && $request->hasHeader('Content-Type', 'application/json')
                && $request['ApiKey'] === 'dummy-key'
                && $request['Text'] === 'hello'
                && $request['Sender'] === 30001234
                && array_keys($request['Recipients']) === [0, 1]
                && array_column($request['Recipients'], 'Destination') === [9121111111, 9122222222]
                && array_column($request['Recipients'], 'UserTraceId') === $result['trace_ids'];
        });
    }

    public function test_payamresan_returns_trace_ids_after_timeout_and_rejects_oversized_batches(): void
    {
        $gateway = new PayamResan('dummy-key', '30001234');
        $traceIds = [];
        Http::fake(function ($request) use (&$traceIds) {
            $traceIds = array_column($request['Recipients'], 'UserTraceId');
            throw new ConnectionException('dummy-key');
        });

        $oversized = $gateway->sendSimpleMessage(array_fill(0, 100, '09121111111'), 'test');
        $this->assertSame(400, $oversized->status());
        $this->assertSame([], $traceIds);

        $response = $gateway->sendSimpleMessage('09121111111', 'test');
        $this->assertSame(500, $response->status());
        $this->assertCount(1, $traceIds);
        $this->assertSame($traceIds, $response->getData(true)['trace_ids']);
        $this->assertStringNotContainsString('dummy-key', $this->responseBody($response));
    }
}
