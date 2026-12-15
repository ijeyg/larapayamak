<?php

namespace Ijeyg\Larapayamak\Tests\Unit\Gateways;

use Ijeyg\Larapayamak\Gateways\PayamakPanel;
use Ijeyg\Larapayamak\Tests\TestCase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

abstract class PayamakPanelTestCase extends TestCase
{
    abstract protected function gateway(): PayamakPanel;

    public function test_posts_a_simple_message_with_sender_and_credentials(): void
    {
        Http::fake(['*' => Http::response(['RetStatus' => 1, 'Value' => '123'])]);

        $response = $this->gateway()->sendSimpleMessage('09121111111', 'hello');
        $this->assertSame(200, $response->status());
        $this->assertSame(['success' => true, 'message_ids' => ['123']], $response->getData(true));
        Http::assertSentCount(1);
        Http::assertSent(function (Request $request) {
            return $request->method() === 'POST'
                && $request->url() === 'https://rest.payamak-panel.com/api/SendSMS/SendSMS'
                && $request->hasHeader('Accept', 'application/json')
                && $request->data() === [
                    'username' => 'user', 'password' => 'password', 'from' => '30001234',
                    'to' => '09121111111', 'text' => 'hello', 'isflash' => 'false',
                ];
        });
    }

    public function test_posts_pattern_parameters_in_their_original_order(): void
    {
        Http::fake(['*' => Http::response(['RetStatus' => 1])]);

        $response = $this->gateway()->sendPatternMessage('09121111111', '13334', ['name' => 'Sam', 'code' => '0123']);
        $this->assertSame(200, $response->status());
        $this->assertTrue($response->getData(true)['success']);
        Http::assertSentCount(1);
        Http::assertSent(function (Request $request) {
            return $request->method() === 'POST'
                && $request->url() === 'https://rest.payamak-panel.com/api/SendSMS/BaseServiceNumber'
                && $request->data() === [
                    'username' => 'user', 'password' => 'password', 'to' => '09121111111',
                    'bodyId' => '13334', 'text' => 'Sam;0123',
                ];
        });
    }

    public function test_reports_the_provider_error_for_both_methods(): void
    {
        Http::fake(['*' => Http::response(['RetStatus' => 10, 'StrRetStatus' => 'Rejected'])]);
        $gateway = $this->gateway();
        foreach ([
            $gateway->sendSimpleMessage('09121111111', 'hello'),
            $gateway->sendPatternMessage('09121111111', '13334', ['code' => '0123']),
        ] as $response) {
            $this->assertSame(400, $response->status());
            $this->assertSame(['success' => false, 'message' => 'Rejected'], $response->getData(true));
        }
        Http::assertSentCount(2);
    }

    public function test_rejects_a_response_with_no_status(): void
    {
        Http::fake(['*' => Http::response(['Value' => '123'])]);
        $response = $this->gateway()->sendSimpleMessage('09121111111', 'hello');
        $this->assertSame(400, $response->status());
        $this->assertFalse($response->getData(true)['success']);
    }

    public function test_keeps_legacy_return_value_support(): void
    {
        Http::fakeSequence()->push(['ReturnValue' => 1])->push(['ReturnValue' => 10]);
        $gateway = $this->gateway();
        $this->assertTrue($gateway->sendSimpleMessage('09121111111', 'hello')->getData(true)['success']);
        $this->assertSame(400, $gateway->sendPatternMessage('09121111111', '13334', ['code' => '0123'])->status());
    }
}
