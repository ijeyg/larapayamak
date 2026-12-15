<?php

namespace Ijeyg\Larapayamak\Tests\Feature;

use Ijeyg\Larapayamak\Exceptions\InvalidGatewayException;
use Ijeyg\Larapayamak\Facades\Larapayamak;
use Ijeyg\Larapayamak\Gateways\FarazSms;
use Ijeyg\Larapayamak\Gateways\Smsir;
use Ijeyg\Larapayamak\LarapayamakServiceProvider;
use Ijeyg\Larapayamak\Services\GatewayManager;
use Ijeyg\Larapayamak\Services\HttpClientService;
use Ijeyg\Larapayamak\Services\SmsService;
use Ijeyg\Larapayamak\Tests\TestCase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

class PackageBootTest extends TestCase
{
    public function test_registers_the_package_service_provider(): void
    {
        $loaded = app()->getLoadedProviders();

        $this->assertArrayHasKey(LarapayamakServiceProvider::class, $loaded);
        $this->assertTrue($loaded[LarapayamakServiceProvider::class]);
    }

    public function test_loads_package_configuration(): void
    {
        $this->assertSame('smsir', config('larapayamak.default'));
        $this->assertIsArray(config('larapayamak.gateways'));
    }

    public function test_registers_config_publish_path(): void
    {
        $paths = LarapayamakServiceProvider::pathsToPublish(LarapayamakServiceProvider::class, 'config');

        $this->assertNotEmpty($paths);
        $this->assertContains(config_path('larapayamak.php'), $paths);
    }

    public function test_resolves_facade_and_container_binding(): void
    {
        $instance = app('larapayamak');

        $this->assertInstanceOf(SmsService::class, $instance);
        $this->assertSame($instance, Larapayamak::getFacadeRoot());
    }

    public function test_resolves_gateway_from_configuration(): void
    {
        config()->set('larapayamak.default', 'farazsms');
        config()->set('larapayamak.gateways.farazsms', [
            'api_key' => 'test-key',
            'line' => '90008361',
        ]);

        $this->assertInstanceOf(FarazSms::class, app(GatewayManager::class)->gateway());
    }

    public function test_throws_for_unsupported_gateway(): void
    {
        config()->set('larapayamak.default', 'unknown_gateway');
        config()->set('larapayamak.gateways.unknown_gateway', ['foo' => 'bar']);

        Http::fake();
        $this->expectException(\InvalidArgumentException::class);
        Larapayamak::sendSimpleMessage('09121111111', 'test');
    }

    public function test_gateway_method_resolves_smsir_provider(): void
    {
        $service = app(SmsService::class);

        $this->assertInstanceOf(Smsir::class, $service->gateway('smsir'));
    }

    public function test_gateway_method_resolves_farazsms_provider(): void
    {
        $service = app(SmsService::class);

        $this->assertInstanceOf(FarazSms::class, $service->gateway('farazsms'));
    }

    public function test_gateway_method_throws_for_invalid_gateway(): void
    {
        $service = app(SmsService::class);

        $this->expectException(\InvalidArgumentException::class);
        $service->gateway('invalid');
    }

    public function test_existing_default_send_methods_still_work(): void
    {
        config()->set('larapayamak.gateways.smsir', [
            'username' => 'test-user', 'token' => 'test-key', 'line' => '30001234',
        ]);
        Http::fake([
            '*' => Http::response(['status' => 1, 'message' => 'ok'], 200),
        ]);

        $response = Larapayamak::sendSimpleMessage('09121111111', 'hello');

        $this->assertTrue($response->getData(true)['success']);
        Http::assertSent(function (Request $request) {
            return $request->method() === 'POST'
                && $request->url() === 'https://api.sms.ir/v1/send/bulk'
                && $request->hasHeader('X-API-KEY', 'test-key')
                && $request->data() === [
                    'lineNumber' => 30001234, 'mobiles' => ['09121111111'], 'messageText' => 'hello',
                ];
        });
    }

    public function test_facade_gateway_chaining_works(): void
    {
        config()->set('larapayamak.gateways.farazsms', [
            'api_key' => 'test-key',
            'line' => '90008361',
        ]);
        Http::fake(['*' => Http::response(['status' => 'success', 'data' => 123], 201)]);

        $response = Larapayamak::gateway('farazsms')->sendSimpleMessage('09121111111', 'hello');

        $this->assertTrue($response->getData(true)['success']);
        Http::assertSent(function (Request $request) {
            return $request->method() === 'POST'
                && $request->url() === 'https://api.iranpayamak.com/ws/v1/sms/simple'
                && $request->hasHeader('Api-Key', 'test-key')
                && $request->hasHeader('Content-Type', 'application/json')
                && json_decode($request->body(), true) === [
                    'text' => 'hello',
                    'recipients' => ['09121111111'],
                    'line_number' => '90008361',
                    'number_format' => 'english',
                ];
        });
        Http::assertSentCount(1);
    }

    public function test_farazsms_sends_patterns_through_the_default_gateway(): void
    {
        config()->set('larapayamak.default', 'farazsms');
        config()->set('larapayamak.gateways.farazsms', [
            'api_key' => 'test-key',
            'line' => '90008361',
        ]);
        Http::fake(['*' => Http::response(['status' => 'success', 'data' => 123], 201)]);

        $response = Larapayamak::sendPatternMessage('+989121111111', 'ABC123', ['code' => '0123']);

        $this->assertSame(['success' => true, 'message_ids' => [123]], $response->getData(true));
        Http::assertSent(function (Request $request) {
            return $request->method() === 'POST'
                && $request->url() === 'https://api.iranpayamak.com/ws/v1/sms/pattern'
                && $request->hasHeader('Api-Key', 'test-key')
                && $request->hasHeader('Content-Type', 'application/json')
                && json_decode($request->body(), true) === [
                    'code' => 'ABC123',
                    'recipient' => '09121111111',
                    'attributes' => ['code' => '0123'],
                    'line_number' => '90008361',
                    'number_format' => 'english',
                ];
        });
        Http::assertSentCount(1);
    }

    public function test_farazsms_does_not_send_legacy_credentials_to_the_new_service(): void
    {
        config()->set('larapayamak.gateways.farazsms', [
            'username' => 'old-user',
            'password' => 'old-password',
            'line' => '90008361',
        ]);
        Http::fake();

        $response = Larapayamak::gateway('farazsms')->sendSimpleMessage('09121111111', 'hello');

        $this->assertSame(400, $response->status());
        $this->assertFalse($response->getData(true)['success']);
        $this->assertStringContainsString('FARAZSMS_API_KEY', $response->getData(true)['message']);
        Http::assertNothingSent();
    }

    public function test_named_gateway_works_with_invalid_default_and_legacy_config(): void
    {
        config()->set('larapayamak.default', 'not-configured');
        config()->set('larapayamak.gateways.smsir', ['token' => 'dummy-key', 'line' => '30001234']);
        Http::fake(['*' => Http::response(['status' => 1])]);

        $response = Larapayamak::gateway('smsir')->sendSimpleMessage('09121111111', 'test');
        $this->assertTrue($response->getData(true)['success']);
        Http::assertSentCount(1);

        $this->expectException(\InvalidArgumentException::class);
        Larapayamak::sendSimpleMessage('09121111111', 'test');
    }

    public function test_custom_gateway_receives_configuration_and_can_be_used_as_default(): void
    {
        $manager = app(GatewayManager::class);
        config()->set('larapayamak.gateways.partner', ['key' => 'partner-key']);
        $manager->extend('partner', function (array $config) {
            return new FarazSms($config['key'], '90008361');
        });

        $this->assertInstanceOf(FarazSms::class, Larapayamak::gateway('partner'));
        config()->set('larapayamak.default', 'partner');
        Http::fake(['*' => Http::response(['status' => 'success'])]);
        $response = Larapayamak::sendSimpleMessage('09121111111', 'test');

        $this->assertTrue($response->getData(true)['success']);
        Http::assertSent(function (Request $request) {
            return $request->hasHeader('Api-Key', 'partner-key');
        });
    }

    public function test_gateway_uses_the_bound_client_until_explicitly_overridden(): void
    {
        Http::fake();
        $client = $this->createMock(HttpClientService::class);
        $client->expects($this->once())->method('connectViaPost')->willReturn(['status' => 'success', 'data' => 12]);
        app()->instance(HttpClientService::class, $client);
        config()->set('larapayamak.gateways.farazsms', ['api_key' => 'key', 'line' => '30001234']);
        $gateway = Larapayamak::gateway('farazsms');
        $this->assertInstanceOf(FarazSms::class, $gateway);
        $first = $gateway->sendSimpleMessage('09121111111', 'test');
        $this->assertSame([12], $first->getData(true)['message_ids']);

        $override = $this->createMock(HttpClientService::class);
        $override->expects($this->once())->method('connectViaPost')->willReturn(['status' => 'error']);
        $gateway->setHttpClient($override);
        $this->assertSame(400, $gateway->sendSimpleMessage('09121111111', 'test')->status());
        Http::assertNothingSent();
    }

    public function test_invalid_extension_throws_a_gateway_exception(): void
    {
        $manager = app(GatewayManager::class);
        config()->set('larapayamak.gateways.broken', ['provider' => null]);
        $manager->extend('broken', static function (array $config) {
            return $config['provider'];
        });

        $this->expectException(InvalidGatewayException::class);
        $manager->gateway('broken');
    }
}
