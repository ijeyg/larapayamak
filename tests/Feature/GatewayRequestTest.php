<?php

namespace Ijeyg\Larapayamak\Tests\Feature;

use Ijeyg\Larapayamak\Exceptions\SmsTransportException;
use Ijeyg\Larapayamak\Gateways\FaraPayamak;
use Ijeyg\Larapayamak\Gateways\FarazSms;
use Ijeyg\Larapayamak\Gateways\MeliPayamak;
use Ijeyg\Larapayamak\Gateways\NikSms;
use Ijeyg\Larapayamak\Gateways\PayamResan;
use Ijeyg\Larapayamak\Gateways\Smsir;
use Ijeyg\Larapayamak\Services\HttpClientService;
use Ijeyg\Larapayamak\Tests\TestCase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

class GatewayRequestTest extends TestCase
{
    public function test_contradictory_responses_cannot_fall_back_to_legacy_success(): void
    {
        Http::fakeSequence()
            ->push(['Result' => true, 'ErrorCode' => 12, 'Error' => 'Rejected'])
            ->push(['Success' => null, 'Result' => true])
            ->push(['Success' => false, 'Result' => true])
            ->push(['RetStatus' => null, 'ReturnValue' => 1, 'StrRetStatus' => 'Rejected'])
            ->push(['RetStatus' => null, 'ReturnValue' => 1]);

        $payam = new PayamResan('dummy-key', '30001234');
        $results = [
            $payam->sendSimpleMessage('09121111111', 'test'),
            $payam->sendPatternMessage('09121111111', 'login', ['p1' => '0123']),
            $payam->sendSimpleMessage('09121111111', 'test'),
            (new MeliPayamak('user', '30001234', 'pass'))->sendSimpleMessage('09121111111', 'test'),
            (new FaraPayamak('user', '30001234', 'pass'))->sendPatternMessage('09121111111', '123', ['code' => '0123']),
        ];
        foreach ($results as $response) {
            $this->assertFalse($response->getData(true)['success']);
            $this->assertSame(400, $response->status());
        }
    }

    public function test_legacy_payamresan_success_requires_no_reported_error(): void
    {
        Http::fakeSequence()
            ->push(['Result' => true, 'Error' => null, 'ErrorCode' => null])
            ->push(['Result' => true, 'Error' => 'Rejected'])
            ->push(['Result' => true, 'ErrorCode' => 12]);

        $gateway = new PayamResan('dummy-key', '30001234');
        foreach ([true, false, false] as $expected) {
            $response = $gateway->sendSimpleMessage('09121111111', 'test');
            $this->assertSame($expected, $response->getData(true)['success']);
        }
    }

    public function test_credentials_echoed_in_provider_errors_and_warnings_are_not_returned(): void
    {
        $secret = 'only-for-this-test';
        $error = 'Rejected key '.$secret;
        Http::fakeSequence()
            ->push(['status' => 0, 'message' => $error])
            ->push(['Success' => false, 'Error' => $error])
            ->push(['RetStatus' => 0, 'StrRetStatus' => $error])
            ->push(['RetStatus' => 0, 'StrRetStatus' => $error])
            ->push(['Status' => 13, 'WarningMessages' => [$error]])
            ->push(['status' => 'success', 'data' => 77, 'warnings' => [['message' => $error]]]);

        foreach ([
            new Smsir('user', '30001234', $secret),
            new PayamResan($secret, '30001234'),
            new MeliPayamak('user', '30001234', $secret),
            new FaraPayamak('user', '30001234', $secret),
            new NikSms('user', '30001234', $secret),
            new FarazSms($secret, '30001234'),
        ] as $index => $gateway) {
            $response = $gateway->sendSimpleMessage('09121111111', 'test');
            $this->assertSame($index >= 4, $response->getData(true)['success']);
            $this->assertStringNotContainsString($secret, $this->responseBody($response));
        }
        Http::assertSentCount(6);
    }

    public function test_redacting_numeric_credentials_preserves_message_ids_and_unrelated_warnings(): void
    {
        Http::fake(['*' => Http::response([
            'Status' => 13, 'NikIds' => [4321], 'WarningMessages' => [['detail' => 123456, 'code' => 42]],
        ])]);

        $gateway = new NikSms('user', '30001234', '123456');
        $result = $gateway->sendSimpleMessage('09121111111', 'test')->getData(true);
        $this->assertSame([4321], $result['message_ids']);
        $this->assertSame([['detail' => '[redacted]', 'code' => 42]], $result['warnings']);
    }

    public function test_redirect_cannot_forward_credentials_or_the_message_to_another_host(): void
    {
        Http::fakeSequence()
            ->push('', 307, ['Location' => 'https://example.invalid/redirect'])
            ->push(['status' => 'success']);

        $response = (new FarazSms('dummy-key', '90008361'))->sendSimpleMessage('09121111111', 'test');
        $this->assertSame(502, $response->status());
        Http::assertSentCount(1);
    }

    public function test_http_errors_and_invalid_json_cannot_report_success(): void
    {
        Http::fakeSequence()
            ->push(['status' => 'success'], 503)
            ->push('not JSON', 200)
            ->push(['status' => 'success'], 302)
            ->push(['status' => 'success'], 429)
            ->push(['status' => 'success'], 401);

        $gateway = new FarazSms('test-key', '90008361');
        foreach ([502, 502, 502, 429, 400] as $status) {
            $response = $gateway->sendSimpleMessage('09121111111', 'test');
            $this->assertSame($status, $response->status());
            $this->assertFalse($response->getData(true)['success']);
        }
        Http::assertSentCount(5);
    }

    public function test_connection_errors_do_not_expose_credentials_or_trigger_retries(): void
    {
        $attempts = 0;
        Http::fake(function () use (&$attempts) {
            $attempts++;
            throw new ConnectionException('Failed with secret-token');
        });

        $response = (new FarazSms('secret-token', '90008361'))->sendSimpleMessage('09121111111', 'test');
        $this->assertSame(1, $attempts);
        $this->assertSame(500, $response->status());
        $this->assertStringNotContainsString('secret-token', $this->responseBody($response));
    }

    public function test_niksms_uses_https_and_configured_timeouts(): void
    {
        config()->set(['larapayamak.connect_timeout' => 2, 'larapayamak.timeout' => 7]);
        Http::fake(function (Request $request, array $options) {
            $this->assertSame('https://niksms.com/fa/PublicApi/GroupSms', $request->url());
            $this->assertSame(2, $options['connect_timeout']);
            $this->assertSame(7, $options['timeout']);

            return Http::response(['status' => 'ok']);
        });

        $result = (new NikSms('user', '30001000', 'pass'))->sendSimpleMessage('09121111111', 'test');
        $this->assertTrue($result->getData(true)['success']);
    }

    public function test_both_payamak_drivers_use_retstatus_and_preserve_message_ids(): void
    {
        Http::fakeSequence()
            ->push(['RetStatus' => 1, 'Value' => '12345'])
            ->push(['RetStatus' => 10, 'ReturnValue' => 1])
            ->push(['RetStatus' => 1, 'Value' => '12346'])
            ->push(['RetStatus' => 10, 'ReturnValue' => 1]);
        foreach ([MeliPayamak::class, FaraPayamak::class] as $index => $class) {
            $gateway = new $class('user', '30001234', 'pass');
            $response = $gateway->sendPatternMessage('09121111111', '123', ['code' => '0123', 'name' => 'Sam']);
            $this->assertSame([(string) (12345 + $index)], $response->getData(true)['message_ids']);
            $failed = $gateway->sendSimpleMessage('09121111111', 'hello');
            $this->assertSame(400, $failed->status());
            $this->assertFalse($failed->getData(true)['success']);
        }
        Http::assertSent(function (Request $request) {
            return $request->url() === 'https://rest.payamak-panel.com/api/SendSMS/BaseServiceNumber'
                && $request['bodyId'] === '123' && $request['text'] === '0123;Sam';
        });
    }

    public function test_invalid_recipients_messages_patterns_and_credentials_never_reach_the_network(): void
    {
        Http::fake();
        foreach ([Smsir::class, FaraPayamak::class, MeliPayamak::class, NikSms::class, PayamResan::class, FarazSms::class] as $class) {
            $gateway = in_array($class, [FarazSms::class, PayamResan::class], true)
                ? new $class('key', '30001234')
                : new $class('user', '30001234', 'key');
            /** @var list<mixed> $invalidNumbers */
            $invalidNumbers = [[], ['09121111111', ''], ' ', 'abc', null];
            foreach ($invalidNumbers as $invalid) {
                $this->assertSame(400, $gateway->sendSimpleMessage($invalid, 'hello')->status());
            }
            $this->assertSame(400, $gateway->sendSimpleMessage('09121111111', '  ')->status());
            $this->assertSame(400, $gateway->sendPatternMessage('', '123', [])->status());
            $this->assertSame(400, $gateway->sendPatternMessage('09121111111', '', ['name' => 'Sam'])->status());
            if (in_array($class, [Smsir::class, FaraPayamak::class, MeliPayamak::class], true)) {
                $this->assertSame(400, $gateway->sendPatternMessage('09121111111', '123', [])->status());
            }
        }

        foreach ([new Smsir('', '30001234', ''), new FaraPayamak('', '30001234', 'pass'),
            new MeliPayamak('user', '', 'pass'), new NikSms('user', '30001234', ''),
            new PayamResan(''), new FarazSms('', '30001234')] as $gateway) {
            $this->assertSame(400, $gateway->sendSimpleMessage('09121111111', 'hello')->status());
        }
        Http::assertNothingSent();
    }

    public function test_smsir_preserves_bulk_and_verify_message_ids(): void
    {
        Http::fakeSequence()
            ->push(['status' => 1, 'data' => ['messageIds' => [32, 33]]])
            ->push(['status' => 1, 'data' => ['messageId' => 34]]);
        $gateway = new Smsir('', '30001234', 'dummy-key');
        $simple = $gateway->sendSimpleMessage(['09121111111', '09122222222'], 'hello');
        $pattern = $gateway->sendPatternMessage('09121111111', 123, ['code' => '0123']);
        $this->assertSame([32, 33], $simple->getData(true)['message_ids']);
        $this->assertSame([34], $pattern->getData(true)['message_ids']);
        Http::assertSent(function (Request $request) {
            return $request->url() === 'https://api.sms.ir/v1/send/verify'
                && $request['Parameters'] === [['Name' => 'code', 'Value' => '0123']];
        });
    }

    public function test_niksms_renders_only_configured_patterns_and_reports_warning_ids(): void
    {
        Http::fake(['*' => Http::response([
            'Status' => 13, 'Id' => 33, 'NikIds' => [44], 'WarningMessages' => ['warning'],
        ])]);
        config()->set('larapayamak.gateways.niksms.patterns', ['login' => 'Code {code} for {name}']);
        $gateway = new NikSms('user', '30001234', 'pass');
        $this->assertSame(400, $gateway->sendPatternMessage('09121111111', 'unknown', [])->status());
        $this->assertSame(400, $gateway->sendPatternMessage('09121111111', 'login', ['code' => '0123'])->status());
        Http::assertNothingSent();

        $result = $gateway->sendPatternMessage('09121111111', 'login', ['code' => '0123', 'name' => 'Sam'])->getData(true);
        $this->assertTrue($result['success']);
        $this->assertSame(33, $result['batch_id']);
        $this->assertSame([44], $result['message_ids']);
        $this->assertSame(['warning'], $result['warnings']);
        Http::assertSent(function (Request $request) {
            return $request['message'] === 'Code 0123 for Sam' && $request['numbers'] === ['09121111111'];
        });
        Http::assertSentCount(1);
    }

    public function test_get_requests_keep_an_existing_query_when_no_parameters_are_passed(): void
    {
        Http::fake(['*' => Http::response(['ok' => true])]);
        $client = new HttpClientService;
        $client->connectViaGet('https://example.invalid/status?id=12');
        $client->connectViaGet('https://example.invalid/status', ['id' => 13]);
        foreach ([12, 13] as $id) {
            Http::assertSent(function (Request $request) use ($id) {
                return $request->url() === 'https://example.invalid/status?id='.$id;
            });
        }
    }

    public function test_every_gateway_normalizes_iranian_recipients_for_text_and_patterns(): void
    {
        config()->set('larapayamak.gateways.niksms.patterns', ['login' => 'Code {p1}']);
        $requests = [];
        Http::fake(function (Request $request) use (&$requests) {
            $requests[] = $request->data();

            return Http::response([]);
        });

        foreach ([
            new FarazSms('key', '30001234'),
            new Smsir('user', '30001234', 'key'),
            new PayamResan('key', '30001234'),
            new MeliPayamak('user', '30001234', 'key'),
            new FaraPayamak('user', '30001234', 'key'),
            new NikSms('user', '30001234', 'key'),
        ] as $gateway) {
            $gateway->sendSimpleMessage(' ۰۰۹۸۹۱۲۱۱۱۱۱۱۱ ', 'hi');
            $gateway->sendPatternMessage('+٩٨٩١٢١١١١١١١', 'login', ['p1' => '0012']);
        }

        Http::assertSentCount(12);
        $local = '09121111111';
        $this->assertSame([$local], $requests[0]['recipients']);
        $this->assertSame($local, $requests[1]['recipient']);
        $this->assertSame([$local], $requests[2]['mobiles']);
        $this->assertSame($local, $requests[3]['Mobile']);
        $this->assertSame(9121111111, $requests[4]['Recipients'][0]['Destination']);
        $this->assertSame(9121111111, $requests[5]['Destination']);
        foreach ([6, 7, 8, 9] as $index) {
            $this->assertSame($local, $requests[$index]['to']);
        }
        $this->assertSame([$local], $requests[10]['numbers']);
        $this->assertSame([$local], $requests[11]['numbers']);
        $this->assertSame('Code 0012', $requests[11]['message']);
    }

    public function test_payamak_panel_preserves_single_recipient_lists(): void
    {
        Http::fake(['*' => Http::response(['RetStatus' => 1])]);
        foreach ([MeliPayamak::class, FaraPayamak::class] as $class) {
            $gateway = new $class('user', '30001234', 'key');
            $gateway->sendSimpleMessage(['+989121111111'], 'test');
        }

        Http::assertSentCount(2);
        Http::assertNotSent(function (Request $request) {
            return $request['to'] !== ['09121111111'];
        });
    }

    public function test_lists_keep_their_order_and_non_iranian_numbers_are_not_rewritten(): void
    {
        Http::fake(['*' => Http::response(['status' => 1])]);
        $gateway = new Smsir('user', '30001234', 'key');
        $gateway->sendSimpleMessage([1 => 9121111111, 3 => '989122222222', 7 => '+442079460000'], 'test');
        Http::assertSent(function (Request $request) {
            return $request['mobiles'] === ['09121111111', '09122222222', '+442079460000'];
        });
    }

    public function test_http_client_reports_a_package_specific_exception_for_invalid_responses(): void
    {
        Http::fake(['*' => Http::response('invalid JSON', 200)]);
        $this->expectException(SmsTransportException::class);
        $this->expectExceptionCode(502);
        (new HttpClientService)->connectViaPost('https://example.invalid/send');
    }
}
