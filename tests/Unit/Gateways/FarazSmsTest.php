<?php

namespace Ijeyg\Larapayamak\Tests\Unit\Gateways;

use Ijeyg\Larapayamak\Gateways\FarazSms;
use Ijeyg\Larapayamak\Services\HttpClientService;
use Ijeyg\Larapayamak\Tests\TestCase;
use Illuminate\Http\Client\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Http;

class FarazSmsTest extends TestCase
{
    public function test_sends_multiple_recipients_as_a_list_of_local_numbers(): void
    {
        Http::fake(['*' => Http::response(['status' => 'success', 'data' => 123], 201)]);
        $gateway = new FarazSms('test-key', '90008361');

        $response = $gateway->sendSimpleMessage([2 => '9121111111', 5 => '00989122222222'], 'hello');

        $this->assertTrue($response->getData(true)['success']);
        Http::assertSent(function (Request $request) {
            return $request['recipients'] === ['09121111111', '09122222222'];
        });
        Http::assertSentCount(1);
    }

    public function test_uses_only_the_configured_key_with_the_legacy_constructor(): void
    {
        config()->set('larapayamak.gateways.farazsms.api_key', 'test-key');
        Http::fake(['*' => Http::response(['status' => 'success', 'data' => 123], 201)]);
        $gateway = new FarazSms('old-user', 'old-password', '90008361');

        $gateway->sendSimpleMessage('09121111111', 'hello');

        Http::assertSent(function (Request $request) {
            return $request->hasHeader('Api-Key', 'test-key')
                && $request['line_number'] === '90008361'
                && strpos($request->body(), 'old-') === false;
        });
    }

    public function test_rejects_a_missing_sender_line_before_sending(): void
    {
        Http::fake();
        $gateway = new FarazSms('test-key', '');

        $response = $gateway->sendPatternMessage('09121111111', 'ABC123', []);

        $this->assertSame(400, $response->status());
        $this->assertFalse($response->getData(true)['success']);
        Http::assertNothingSent();
    }

    public function test_handles_a_non_json_response_as_a_failure(): void
    {
        Http::fake(['*' => Http::response('Service unavailable', 503)]);
        $gateway = new FarazSms('test-key', '90008361');

        $response = $gateway->sendSimpleMessage('09121111111', 'hello');

        $this->assertSame(502, $response->status());
        $this->assertFalse($response->getData(true)['success']);
    }

    public function test_preserves_pattern_warnings_without_rejecting_an_accepted_send(): void
    {
        $warnings = [['code' => 'service_pattern_on_non_service_line']];
        Http::fake(['*' => Http::response(['status' => 'success', 'data' => 123, 'warnings' => $warnings], 201)]);
        $gateway = new FarazSms('test-key', '90008361');

        $response = $gateway->sendPatternMessage('09121111111', 'ABC123', []);

        $this->assertSame(['success' => true, 'warnings' => $warnings, 'message_ids' => [123]], $response->getData(true));
        Http::assertSent(function (Request $request) {
            return json_decode($request->body())->attributes instanceof \stdClass;
        });
    }

    public function test_sends_a_simple_message_successfully(): void
    {
        $mockHttpClient = $this->createMock(HttpClientService::class);
        $mockHttpClient->expects($this->once())->method('connectViaPost')
            ->willReturn(['status' => 'success', 'data' => 123, 'messages' => 'Message sent successfully']);

        $smsService = new FarazSms('test-key', '90008361');
        $smsService->setHttpClient($mockHttpClient);

        $response = $smsService->sendSimpleMessage('9121111111', 'Test message');
        $responseData = $response->getData(true);

        $this->assertInstanceOf(JsonResponse::class, $response);
        $this->assertTrue($responseData['success']);
        $this->assertSame(200, $response->status());
        $this->assertSame('Message sent successfully', $responseData['message']);
    }

    public function test_fails_to_send_a_simple_message(): void
    {
        $mockHttpClient = $this->createMock(HttpClientService::class);
        $mockHttpClient->expects($this->once())->method('connectViaPost')
            ->willReturn(['status' => 'error', 'message' => 'Invalid credentials']);

        $smsService = new FarazSms('test-key', '90008361');
        $smsService->setHttpClient($mockHttpClient);

        $response = $smsService->sendSimpleMessage('9121111111', 'Test message');
        $responseData = $response->getData(true);

        $this->assertInstanceOf(JsonResponse::class, $response);
        $this->assertFalse($responseData['success']);
        $this->assertSame(400, $response->status());
        $this->assertSame('Invalid credentials', $responseData['message']);
    }

    public function test_handles_exception_properly_in_send_simple_message(): void
    {
        $mockHttpClient = $this->createMock(HttpClientService::class);
        $mockHttpClient->expects($this->once())->method('connectViaPost')
            ->willThrowException(new \Exception('Connection timeout'));

        $smsService = new FarazSms('test-key', '90008361');
        $smsService->setHttpClient($mockHttpClient);

        $response = $smsService->sendSimpleMessage('9121111111', 'Test message');
        $responseData = $response->getData(true);

        $this->assertInstanceOf(JsonResponse::class, $response);
        $this->assertFalse($responseData['success']);
        $this->assertSame(500, $response->status());
        $this->assertSame('Could not contact SMS gateway.', $responseData['message']);
    }

    public function test_sends_a_pattern_message_successfully(): void
    {
        $mockHttpClient = $this->createMock(HttpClientService::class);
        $mockHttpClient->expects($this->once())->method('connectViaPost')
            ->willReturn(['status' => 'success', 'data' => 123]);

        $smsService = new FarazSms('test-key', '90008361');
        $smsService->setHttpClient($mockHttpClient);

        $parameters = ['name' => 'John Doe'];

        $response = $smsService->sendPatternMessage('9121111111', '13334', $parameters);
        $responseData = $response->getData(true);

        $this->assertInstanceOf(JsonResponse::class, $response);
        $this->assertTrue($responseData['success']);
        $this->assertSame(200, $response->status());
    }

    public function test_fails_to_send_a_pattern_message(): void
    {
        $mockHttpClient = $this->createMock(HttpClientService::class);
        $mockHttpClient->expects($this->once())->method('connectViaPost')
            ->willReturn(['status' => 'error', 'messages' => ['code' => ['Invalid pattern']]]);

        $smsService = new FarazSms('test-key', '90008361');
        $smsService->setHttpClient($mockHttpClient);

        $parameters = ['name' => 'John Doe'];

        $response = $smsService->sendPatternMessage('9121111111', '13334', $parameters);
        $responseData = $response->getData(true);

        $this->assertInstanceOf(JsonResponse::class, $response);
        $this->assertFalse($responseData['success']);
        $this->assertSame(400, $response->status());
        $this->assertSame('Invalid pattern', $responseData['message']);
    }

    public function test_handles_exception_properly_in_send_pattern_message(): void
    {
        $mockHttpClient = $this->createMock(HttpClientService::class);
        $mockHttpClient->expects($this->once())->method('connectViaPost')
            ->willThrowException(new \Exception('Connection timeout'));

        $smsService = new FarazSms('test-key', '90008361');
        $smsService->setHttpClient($mockHttpClient);

        $parameters = ['name' => 'John Doe'];

        $response = $smsService->sendPatternMessage('9121111111', '13334', $parameters);
        $responseData = $response->getData(true);

        $this->assertInstanceOf(JsonResponse::class, $response);
        $this->assertFalse($responseData['success']);
        $this->assertSame(500, $response->status());
        $this->assertSame('Could not contact SMS gateway.', $responseData['message']);
    }
}
