# Larapayamak

> Unified Laravel SMS package for Iranian providers with clean multi-gateway switching.

[![PHP Version](https://img.shields.io/badge/PHP-%5E8.2-777BB4?logo=php&logoColor=white)](https://www.php.net/)
[![Laravel Version](https://img.shields.io/badge/Laravel-12%20%7C%2013-FF2D20?logo=laravel&logoColor=white)](https://laravel.com/)
[![CI](https://img.shields.io/github/actions/workflow/status/ijeyg/larapayamak/run-tests.yml?branch=main&label=CI)](https://github.com/ijeyg/larapayamak/actions/workflows/run-tests.yml)
[![License](https://img.shields.io/badge/License-MIT-green.svg)](LICENSE.md)

A lightweight and practical SMS abstraction for Laravel projects that need to switch providers without rewriting business logic.

## ✨ Key Highlights
- Multi-gateway architecture for Iranian SMS providers
- Runtime gateway switching via `gateway($name)`
- Facade + Dependency Injection support
- Simple SMS and pattern/template SMS APIs
- Laravel package auto-discovery
- Contract-based provider abstraction
- CI-tested quality pipeline (Pest, PHPStan, Pint)

---

## Why Larapayamak? 🚀
If your application depends on SMS delivery (OTP, notifications, order updates), provider lock-in is risky. Larapayamak gives you one consistent API while keeping provider selection flexible.

---

## Features
- ✅ Unified API through `Ijeyg\Larapayamak\Services\SmsService`
- ✅ Facade API through `Ijeyg\Larapayamak\Facades\Larapayamak`
- ✅ Multi-gateway runtime selection via `gateway('provider')`
- ✅ Default gateway from config/env (`SMS_GATEWAY`)
- ✅ Pattern/template messaging support where provider supports it
- ✅ Package auto-discovery (service provider + facade alias)
- ✅ Clean separation using provider contract (`SmsProviderInterface`)
- ✅ Test suite with Pest + architecture checks

---

## Supported SMS Gateways

| Gateway | Simple SMS | Pattern SMS | Notes |
|---|---|---|---|
| SMS.ir (`smsir`) | ✅ | ✅ | Uses API token header (`X-API-KEY`) |
| FaraPayamak (`farapayamak`) | ✅ | ✅ | Uses Payamak REST endpoints |
| FarazSms (`farazsms`) | ✅ | ✅ | Supports recipient array in simple send |
| MeliPayamak (`melipayamak`) | ✅ | ✅ | Uses Payamak REST endpoints |
| NikSms (`niksms`) | ✅ | Local | Renders configured templates and sends regular SMS |
| PayamResan (`payamresan`) | ✅ | ✅ | Uses API key and token endpoints |

---

## Installation

Upgrading from 1.x? Read the [2.0 upgrade guide](UPGRADING.md) before deploying, especially if you use FarazSMS. See the [changelog](CHANGELOG.md) for the complete release notes.

```bash
composer require "ijeyg/larapayamak:^2.0"
```

Laravel auto-discovers:
- `Ijeyg\Larapayamak\LarapayamakServiceProvider`
- Facade alias: `Larapayamak`

---

## Configuration

Publish config:

```bash
php artisan vendor:publish --provider="Ijeyg\Larapayamak\LarapayamakServiceProvider" --tag="config"
```

Config file path:

```text
config/larapayamak.php
```

---

## Environment Variables

Set the default gateway:

```env
SMS_GATEWAY=smsir
```

Full example for all gateways:

```env
# Default gateway
SMS_GATEWAY=smsir

# SMS.ir
SMSIR_USERNAME=
SMSIR_TOKEN=
SMSIR_LINE=

# FaraPayamak
FARAPAYAMAK_USERNAME=
FARAPAYAMAK_PASSWORD=
FARAPAYAMAK_LINE=

# MeliPayamak
MELIPAYAMAK_USERNAME=
MELIPAYAMAK_PASSWORD=
MELIPAYAMAK_LINE=

# FarazSms
FARAZSMS_API_KEY=
FARAZSMS_LINE=

# NikSms
NIKSMS_USERNAME=
NIKSMS_PASSWORD=
NIKSMS_LINE=

# PayamResan
PAYAMRESAN_APITOKEN=
PAYAMRESAN_LINE=

SMS_CONNECT_TIMEOUT=10
SMS_TIMEOUT=30
```

### Sending and upgrades

If you have published the configuration, merge the new keys from [config/larapayamak.php](config/larapayamak.php) and refresh the config cache. Timeouts are in seconds. The client sends each request once. Before retrying a timeout, check whether the provider accepted the message.

- SMS.ir uses `SMSIR_TOKEN` for both methods and a numeric `SMSIR_LINE` for simple messages. The legacy username argument is still accepted.
- Set `PAYAMRESAN_LINE` to your active sender for bulk SMS. Omitting it retains the previous sender value of `0`. [PayamResan V3](https://github.com/Mojeshahr/sms-webservice-spec/blob/main/specs/v3/openapi.yaml) accepts up to 99 recipients per bulk request and template fields `p1` through `p10`.
- For NikSms, define `'patterns' => ['login' => 'Your code is {code}']` inside `gateways.niksms`. This sends ordinary SMS via GroupSms. An unknown template or a missing value cancels the send.
- To register a custom gateway, call `app(\Ijeyg\Larapayamak\Services\GatewayManager::class)->extend('partner', fn (array $config) => new PartnerGateway($config))` in your application's service provider. The factory receives `gateways.partner` and must return an implementation of `SmsProviderInterface`.

### FarazSMS setup and upgrades

The `farazsms` gateway uses the [official FarazSMS API](https://panel.iranpayamak.com/web-service-llms.txt) at `https://api.iranpayamak.com`. Set `FARAZSMS_API_KEY` to a key from your FarazSMS panel and `FARAZSMS_LINE` to your sender line. Use your approved FarazSMS pattern code and its named attributes for template messages.

If you already published `config/larapayamak.php`, replace the `username` and `password` entries under `gateways.farazsms` with `'api_key' => env('FARAZSMS_API_KEY', ''),` and keep `line`. Rebuild cached configuration with `php artisan config:cache` if applicable. The driver ignores old credentials and sends the key only in the `Api-Key` header.

---

## Architecture

### Core classes
- `Ijeyg\Larapayamak\Services\SmsService`
- `Ijeyg\Larapayamak\Services\GatewayManager`
- `Ijeyg\Larapayamak\Contracts\SmsProviderInterface`
- `Ijeyg\Larapayamak\Facades\Larapayamak`

### Message flow
1. App code calls `Larapayamak` facade or injected `SmsService`
2. `SmsService` delegates to selected provider
3. Provider sends request through internal HTTP client
4. Package returns `Illuminate\Http\JsonResponse`

---

## Basic Usage

All built-in gateways accept Iranian mobile numbers as `09121111111`, `9121111111`, `989121111111`, `+989121111111`, or `00989121111111`. Persian and Arabic digits are converted to ASCII for recipient numbers. A list with an invalid recipient fails before any network request. Pattern parameters keep their original values, including leading zeros.

### 1) Facade usage

```php
use Ijeyg\Larapayamak\Facades\Larapayamak;

$response = Larapayamak::sendSimpleMessage('09121111111', 'Hello');
```

```php
use Ijeyg\Larapayamak\Facades\Larapayamak;

$response = Larapayamak::sendPatternMessage('09121111111', '1234', [
    'code' => '7788',
]);
```

### 2) Dependency Injection usage

```php
use Ijeyg\Larapayamak\Services\SmsService;

class SmsController
{
    public function send(SmsService $sms)
    {
        return $sms->sendSimpleMessage('09121111111', 'Welcome');
    }
}
```

### 3) Controller example

```php
<?php

namespace App\Http\Controllers;

use Ijeyg\Larapayamak\Services\SmsService;
use Illuminate\Http\JsonResponse;

class NotificationController extends Controller
{
    public function otp(SmsService $sms): JsonResponse
    {
        $response = $sms->sendPatternMessage('09121111111', 'OTP_TEMPLATE', [
            'code' => '4532',
        ]);

        $data = $response->getData(true);

        if (($data['success'] ?? false) !== true) {
            return response()->json(['ok' => false, 'gateway' => $data], 422);
        }

        return response()->json(['ok' => true, 'gateway' => $data]);
    }
}
```

### 4) Service class example

```php
<?php

namespace App\Services;

use Ijeyg\Larapayamak\Services\SmsService;

class OtpSender
{
    public function __construct(private SmsService $sms)
    {
    }

    public function send(string $mobile, string $code): array
    {
        $response = $this->sms->sendPatternMessage($mobile, 'OTP_TEMPLATE', [
            'code' => $code,
        ]);

        return $response->getData(true);
    }
}
```

---

## Multi-Gateway Usage (Main Feature) 🔁

Runtime switching without changing your domain logic:

```php
use Ijeyg\Larapayamak\Facades\Larapayamak;

Larapayamak::gateway('smsir')->sendPatternMessage('09121111111', '1234', ['code' => '7788']);
Larapayamak::gateway('farazsms')->sendSimpleMessage('09121111111', 'Hello');
```

### Per-gateway examples

```php
Larapayamak::gateway('smsir')->sendSimpleMessage('09121111111', 'Hello from SMS.ir');
Larapayamak::gateway('smsir')->sendPatternMessage('09121111111', '1234', ['code' => '7788']);
```

```php
Larapayamak::gateway('farapayamak')->sendSimpleMessage('09121111111', 'Hello from FaraPayamak');
Larapayamak::gateway('farapayamak')->sendPatternMessage('09121111111', '1234', ['name' => 'Ali']);
```

```php
Larapayamak::gateway('farazsms')->sendSimpleMessage('09121111111', 'Hello from FarazSms');
Larapayamak::gateway('farazsms')->sendPatternMessage('09121111111', 'PATTERN_CODE', ['name' => 'Ali']);
```

```php
Larapayamak::gateway('melipayamak')->sendSimpleMessage('09121111111', 'Hello from MeliPayamak');
Larapayamak::gateway('melipayamak')->sendPatternMessage('09121111111', '1234', ['code' => '7788']);
```

```php
Larapayamak::gateway('niksms')->sendSimpleMessage('09121111111', 'Hello from NikSms');
// Define the local login template in the config before sending.
Larapayamak::gateway('niksms')->sendPatternMessage('09121111111', 'login', ['code' => '0123']);
```

```php
Larapayamak::gateway('payamresan')->sendSimpleMessage('09121111111', 'Hello from PayamResan');
Larapayamak::gateway('payamresan')->sendPatternMessage('09121111111', 'TemplateKey', ['p1' => 'value']);
```

---

## Error Handling

- Gateway send methods return `JsonResponse` with success state.
- `success` indicates acceptance by the gateway. Delivery requires a separate status check. Responses may include `message_ids`, `batch_id`, `trace_ids` or `warnings`. PayamResan bulk trace IDs follow input order and are also available after a connection failure.
- Invalid input or a rejected request returns `400`, rate limiting returns `429`, connection exceptions return `500` and invalid upstream responses or server errors return `502`.
- Invalid gateway names or configuration throw `Ijeyg\Larapayamak\Exceptions\InvalidGatewayException`, a subclass of `InvalidArgumentException`.
- You can bind `Ijeyg\Larapayamak\Services\HttpClientService` in Laravel's container. Calling `setHttpClient()` on a built-in gateway overrides that binding for that instance. Direct HTTP client calls throw `SmsTransportException` for non-2xx or invalid JSON responses. The gateway send methods still return `JsonResponse`.

Example:

```php
$response = Larapayamak::gateway('smsir')->sendSimpleMessage('09121111111', 'Test');
$data = $response->getData(true);

if (($data['success'] ?? false) !== true) {
    // handle failure
}
```

---

## Real-World Use Cases
- OTP / verification codes
- E-commerce order status updates
- Transaction notifications
- Marketing campaigns with provider fallback strategy

---

## OTP Example

```php
Larapayamak::gateway('smsir')->sendPatternMessage('09121111111', 'OTP_TEMPLATE', [
    'code' => '9123',
]);
```

## E-commerce Example

```php
Larapayamak::gateway('farazsms')->sendSimpleMessage(
    '09121111111',
    'Your order #1042 has been shipped.'
);
```

## Multi-Provider Strategy
Use one default provider for normal traffic and switch per action/tenant when needed:
- Default from `SMS_GATEWAY`
- Override at runtime with `gateway('...')`
- Keep your business logic provider-agnostic

---

## Testing & Quality

The tests block unexpected HTTP requests. They check the URL, headers and payloads without sending SMS. CI runs PHPStan at level 8 on both `src` and `tests`, checks formatting with Pint and checks PHPUnit's final status to catch empty or risky test runs.

```bash
composer audit --locked
composer test:ci
composer analyse
composer format:check
```

Every CI job installs stable dependencies and runs `composer audit --locked` including development tools. A security advisory fails the job.

---

## Supported Versions

| Laravel | PHP versions tested in CI |
| --- | --- |
| 12.77 or later in 12.x | 8.2, 8.3, 8.4 |
| 13.46 or later in 13.x | 8.3, 8.4 |

The package still accepts Laravel 10 and 11 for existing applications. Both have reached [end of security support](https://laravel.com/docs/13.x/releases#support-policy) and are outside the CI matrix. Audit the consuming application's own lock file after upgrading.

---

## Contributing
PRs and issues are welcome.

Recommended local workflow:

```bash
composer update --with-all-dependencies
composer audit --locked
composer analyse
composer test:ci
vendor/bin/pint
```

---

## License
MIT. See [LICENSE.md](LICENSE.md).

---
---

# مستندات فارسی

## معرفی پکیج
**Larapayamak** یک پکیج لاراول برای ارسال پیامک از چند سرویس‌دهنده ایرانی با یک API یکپارچه است.  
فلسفه پکیج ساده است: کد کسب‌وکار شما نباید با عوض شدن Provider تغییر کند.

## چرا Larapayamak؟ 🌟
- یک API ثابت برای چند سرویس‌دهنده
- سوییچ سریع درگاه در زمان اجرا با `gateway(...)`
- مناسب OTP، فروشگاه اینترنتی و پیامک‌های تراکنشی
- استفاده راحت با Facade یا Dependency Injection
- ساختار تمیز بر پایه Contract

---

## ویژگی‌ها
- پشتیبانی از چند درگاه پیامکی ایرانی
- ارسال پیامک ساده و پترن (در درگاه‌های پشتیبانی‌شده)
- انتخاب درگاه پیش‌فرض با `.env`
- تغییر درگاه به‌صورت پویا داخل کد
- Auto-discovery در لاراول
- پوشش تست و CI

---

## درگاه‌های پشتیبانی‌شده

| نام درگاه | پیامک ساده | پیامک پترن | توضیح |
|---|---|---|---|
| SMS.ir (`smsir`) | ✅ | ✅ | مناسب OTP و پیامک تراکنشی |
| FaraPayamak (`farapayamak`) | ✅ | ✅ | مبتنی بر API پایامک |
| FarazSms (`farazsms`) | ✅ | ✅ | در پیامک ساده، ورودی آرایه گیرنده هم پشتیبانی می‌شود |
| MeliPayamak (`melipayamak`) | ✅ | ✅ | ساختار نزدیک به FaraPayamak |
| NikSms (`niksms`) | ✅ | محلی | جای‌گذاری متغیرهای قالب و ارسال پیامک عادی |
| PayamResan (`payamresan`) | ✅ | ✅ | مبتنی بر API Key |

---

## نصب و راه‌اندازی

برای ارتقا از نسخهٔ ۱، ابتدا [راهنمای ارتقا به ۲](UPGRADING.md) و [تغییرات نسخه](CHANGELOG.md) را بخوانید. کاربران فراز اس‌ام‌اس باید کلید API را در تنظیمات ثبت کنند.

```bash
composer require "ijeyg/larapayamak:^2.0"
```

پکیج به‌صورت خودکار Service Provider و Facade را رجیستر می‌کند.

### انتشار فایل تنظیمات

```bash
php artisan vendor:publish --provider="Ijeyg\Larapayamak\LarapayamakServiceProvider" --tag="config"
```

مسیر فایل:

```text
config/larapayamak.php
```

---

## متغیرهای محیطی

درگاه پیش‌فرض:

```env
SMS_GATEWAY=smsir
```

نمونه کامل برای همه درگاه‌ها:

```env
SMS_GATEWAY=smsir

SMSIR_USERNAME=
SMSIR_TOKEN=
SMSIR_LINE=

FARAPAYAMAK_USERNAME=
FARAPAYAMAK_PASSWORD=
FARAPAYAMAK_LINE=

MELIPAYAMAK_USERNAME=
MELIPAYAMAK_PASSWORD=
MELIPAYAMAK_LINE=

FARAZSMS_API_KEY=
FARAZSMS_LINE=

NIKSMS_USERNAME=
NIKSMS_PASSWORD=
NIKSMS_LINE=

PAYAMRESAN_APITOKEN=
PAYAMRESAN_LINE=

SMS_CONNECT_TIMEOUT=10
SMS_TIMEOUT=30
```

### تنظیمات ارسال و ارتقا

اگر فایل تنظیمات را قبلاً منتشر کرده‌اید، کلیدهای جدید را از [فایل تنظیمات پکیج](config/larapayamak.php) به آن اضافه کنید و کش تنظیمات را تازه کنید. زمان‌های اتصال و درخواست برحسب ثانیه‌اند. ارسال خودکار تکرار نمی‌شود. پس از قطع ارتباط، پیش از ارسال مجدد وضعیت ثبت پیامک را بررسی کنید.

- در SMS.ir برای هر دو متد به `SMSIR_TOKEN` و برای ارسال ساده به خط عددی `SMSIR_LINE` نیاز دارید. ورودی قدیمی نام کاربری همچنان پذیرفته می‌شود.
- برای پیام‌رسان، خط فعال را در `PAYAMRESAN_LINE` قرار دهید. در نبود آن مقدار قبلی `0` حفظ می‌شود. [نسخه ۳ پیام‌رسان](https://github.com/Mojeshahr/sms-webservice-spec/blob/main/specs/v3/openapi.yaml) در هر ارسال گروهی حداکثر ۹۹ گیرنده و برای پترن متغیرهای `p1` تا `p10` را می‌پذیرد.
- برای نیک‌اس‌ام‌اس، داخل `gateways.niksms` مقدار `'patterns' => ['login' => 'کد ورود شما {code}']` را تعریف کنید. پکیج متن را محلی می‌سازد و از طریق `GroupSms` به‌صورت پیامک عادی می‌فرستد. قالب ناشناخته یا متغیر ناقص ارسال نمی‌شود.
- برای ثبت درگاه سفارشی در سرویس‌پروایدر برنامه، از `app(\Ijeyg\Larapayamak\Services\GatewayManager::class)->extend('partner', fn (array $config) => new PartnerGateway($config))` استفاده کنید. ورودی تابع تنظیمات `gateways.partner` است و خروجی باید `SmsProviderInterface` را پیاده‌سازی کند.

### راه‌اندازی و به‌روزرسانی فراز اس‌ام‌اس

درگاه `farazsms` از [وب‌سرویس رسمی فراز](https://panel.iranpayamak.com/web-service-llms.txt) روی `https://api.iranpayamak.com` استفاده می‌کند. در پنل فراز از بخش «خدمات و وب‌سرویس» و «لیست کلیدهای دسترسی» کلید بسازید. کلید را در `FARAZSMS_API_KEY` و خط فرستنده را در `FARAZSMS_LINE` قرار دهید. برای ارسال پترنی، کد پترن تأییدشده و نام متغیرهای آن را از پنل فراز بگیرید.

اگر قبلاً فایل `config/larapayamak.php` را منتشر کرده‌اید، در بخش `gateways.farazsms` به‌جای `username` و `password` عبارت `'api_key' => env('FARAZSMS_API_KEY', ''),` را بگذارید و `line` را نگه دارید. اگر تنظیمات کش شده‌اند، `php artisan config:cache` را اجرا کنید. درایور اطلاعات ورود قبلی را نادیده می‌گیرد و کلید را فقط در هدر `Api-Key` می‌فرستد.

---

## معماری پکیج

### ایده اصلی
- `SmsService` نقطه ورود اصلی برای ارسال پیامک است.
- `GatewayManager` Provider مناسب را انتخاب می‌کند.
- همه Providerها قرارداد `SmsProviderInterface` را پیاده‌سازی می‌کنند.

### روند اجرا
1. فراخوانی از Facade یا سرویس تزریق‌شده
2. انتخاب درگاه پیش‌فرض یا درگاه مشخص‌شده با `gateway()`
3. ارسال درخواست به سرویس‌دهنده
4. دریافت خروجی به‌صورت `JsonResponse`

---

## استفاده پایه

همه درگاه‌های داخلی شماره ایران را به شکل‌های `09121111111`، `9121111111`، `989121111111`، `+989121111111` و `00989121111111` می‌پذیرند. رقم‌های فارسی و عربی در شماره گیرنده به انگلیسی تبدیل می‌شوند. وجود یک گیرنده نامعتبر جلوی ارسال کل فهرست را می‌گیرد. مقدار متغیرهای پترن، از جمله صفرهای ابتدایی کد، حفظ می‌شود.

### استفاده با Facade

```php
use Ijeyg\Larapayamak\Facades\Larapayamak;

Larapayamak::sendSimpleMessage('09121111111', 'سلام');

Larapayamak::sendPatternMessage('09121111111', '1234', [
    'code' => '7788',
]);
```

### استفاده با Dependency Injection

```php
use Ijeyg\Larapayamak\Services\SmsService;

class SmsController
{
    public function send(SmsService $sms)
    {
        return $sms->sendSimpleMessage('09121111111', 'خوش آمدید');
    }
}
```

---

## استفاده از چند Gateway (ویژگی کلیدی) 🔁

```php
use Ijeyg\Larapayamak\Facades\Larapayamak;

Larapayamak::gateway('smsir')->sendPatternMessage('09121111111', '1234', ['code' => '7788']);
Larapayamak::gateway('farazsms')->sendSimpleMessage('09121111111', 'سلام از فراز');
```

### نمونه برای هر درگاه

```php
Larapayamak::gateway('smsir')->sendSimpleMessage('09121111111', 'سلام از SMS.ir');
Larapayamak::gateway('smsir')->sendPatternMessage('09121111111', '1234', ['code' => '7788']);
```

```php
Larapayamak::gateway('farapayamak')->sendSimpleMessage('09121111111', 'سلام از فراپیامک');
Larapayamak::gateway('farapayamak')->sendPatternMessage('09121111111', '1234', ['name' => 'علی']);
```

```php
Larapayamak::gateway('farazsms')->sendSimpleMessage('09121111111', 'سلام از فراز');
Larapayamak::gateway('farazsms')->sendPatternMessage('09121111111', 'PATTERN_CODE', ['name' => 'علی']);
```

```php
Larapayamak::gateway('melipayamak')->sendSimpleMessage('09121111111', 'سلام از ملی‌پیامک');
Larapayamak::gateway('melipayamak')->sendPatternMessage('09121111111', '1234', ['code' => '7788']);
```

```php
Larapayamak::gateway('niksms')->sendSimpleMessage('09121111111', 'سلام از نیک‌اس‌ام‌اس');
// ابتدا قالب محلی login را در تنظیمات تعریف کنید.
Larapayamak::gateway('niksms')->sendPatternMessage('09121111111', 'login', ['code' => '0123']);
```

```php
Larapayamak::gateway('payamresan')->sendSimpleMessage('09121111111', 'سلام از پیام‌رسان');
Larapayamak::gateway('payamresan')->sendPatternMessage('09121111111', 'TemplateKey', ['p1' => 'value']);
```

---

## مدیریت خطا
- مقدار `success` پذیرش درخواست از طرف درگاه را نشان می‌دهد. تحویل پیامک نیازمند استعلام جداگانه است. بسته به درگاه، پاسخ ممکن است شامل `message_ids`، `batch_id`، `trace_ids` یا `warnings` باشد. شناسه‌های پیگیری ارسال گروهی پیام‌رسان به ترتیب گیرندگان برمی‌گردند و هنگام خطای اتصال هم در دسترس‌اند.
- خطای ورودی یا رد درخواست کد `400`، محدودیت نرخ `429`، خطای اتصال `500` و خطای سرور درگاه یا پاسخ نامعتبر `502` برمی‌گرداند.
- در خطاهای شبکه یا خطاهای سرویس‌دهنده، خروجی `JsonResponse` با `success=false` برمی‌گردد.
- نام درگاه یا تنظیمات نامعتبر باعث `Ijeyg\Larapayamak\Exceptions\InvalidGatewayException` می‌شود. بلوک‌های قبلی `catch (InvalidArgumentException $e)` همچنان این خطا را می‌گیرند.
- می‌توانید `Ijeyg\Larapayamak\Services\HttpClientService` را در کانتینر لاراول ثبت کنید. فراخوانی `setHttpClient()` روی یک درگاه داخلی فقط کلاینت همان نمونه را عوض می‌کند. در استفاده مستقیم از کلاینت، پاسخ خارج از بازه ۲xx یا JSON نامعتبر باعث `SmsTransportException` می‌شود. خروجی متدهای ارسال درگاه همچنان `JsonResponse` است.
- بهتر است همیشه مقدار `success` را چک کنید.

```php
$response = Larapayamak::gateway('smsir')->sendSimpleMessage('09121111111', 'test');
$data = $response->getData(true);

if (($data['success'] ?? false) !== true) {
    // مدیریت خطا
}
```

---

## مثال‌های واقعی

### OTP

```php
Larapayamak::gateway('smsir')->sendPatternMessage('09121111111', 'OTP_TEMPLATE', [
    'code' => '9123',
]);
```

### فروشگاه اینترنتی

```php
Larapayamak::gateway('farazsms')->sendSimpleMessage(
    '09121111111',
    'سفارش شما با کد 1042 ارسال شد.'
);
```

### استراتژی چند‌سرویس‌دهنده
اگر پایداری ارسال برای شما مهم است:
- یک درگاه پیش‌فرض در `.env` داشته باشید.
- برای سناریوهای خاص (مثل OTP یا پیامک تبلیغاتی)، درگاه را با `gateway(...)` تغییر دهید.
- منطق دامنه را مستقل از Provider نگه دارید.

---

## تست‌ها و کیفیت کد

```bash
composer audit --locked
composer test:ci
composer analyse
composer format:check
```

تست‌ها درخواست HTTP پیش‌بینی‌نشده را مسدود می‌کنند و بدون ارسال پیامک، آدرس، هدرها و بدنه درخواست را بررسی می‌کنند. CI روی سورس و تست‌ها PHPStan سطح ۸ و Pint اجرا می‌کند. نتیجه نهایی PHPUnit هم بررسی می‌شود تا اجرای خالی یا پرریسک موفق گزارش نشود.

در هر اجرای CI، نسخه‌های پایدار وابستگی‌ها نصب می‌شوند. دستور `composer audit --locked` ابزارهای توسعه را هم بررسی می‌کند و با مشاهدهٔ هشدار امنیتی، اجرای CI شکست می‌خورد.

---

## نسخه‌های پشتیبانی‌شده

| Laravel | نسخه‌های PHP در CI |
| --- | --- |
| از 12.77 در شاخهٔ 12.x | 8.2، 8.3، 8.4 |
| از 13.46 در شاخهٔ 13.x | 8.3، 8.4 |

برای سازگاری با پروژه‌های قدیمی، نصب پکیج روی Laravel 10 و 11 همچنان مجاز است. [پشتیبانی امنیتی](https://laravel.com/docs/13.x/releases#support-policy) این دو نسخه پایان یافته و در CI تست نمی‌شوند. پس از ارتقا، فایل قفل برنامهٔ خودتان را هم با `composer audit --locked` بررسی کنید.

---

## تغییرات
برای مشاهده تغییرات هر نسخه، فایل [CHANGELOG.md](CHANGELOG.md) را بررسی کنید.

## مشارکت‌کنندگان
برای مشارکت در توسعه، لطفاً راهنمای مشارکت را بررسی کنید و Pull Request بفرستید.  
لیست مشارکت‌کنندگان پروژه در GitHub قابل مشاهده است.

## امنیت
اگر مشکل امنیتی پیدا کردید، لطفاً آن را عمومی منتشر نکنید و از طریق ایمیل زیر اطلاع دهید:  
`javadgeravand96@gmail.com`

## لایسنس
توسعه و انتشار این پکیج تحت لایسنس [MIT](LICENSE.md) انجام می‌شود.
