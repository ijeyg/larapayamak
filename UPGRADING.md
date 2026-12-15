# ارتقا از نسخهٔ ۱ به ۲

[English guide](#upgrading-from-1x-to-20)

نسخهٔ ۲ به تغییر پایگاه داده نیاز ندارد. قبل از ارتقا، فایل‌های Composer و تنظیمات فعلی را برای بازگشت به نسخهٔ قبل نگه دارید. از تنظیمات حاوی کلیدها در جای امن نسخهٔ پشتیبان بگیرید.

## ۱. بررسی نسخه و نصب

نسخه‌های تحت آزمون Laravel 12 از 12.77 با PHP 8.2 و Laravel 13 از 13.46 با PHP 8.3 شروع می‌شوند. سازگاری با Laravel 10 و 11 در Composer حفظ شده ولی این دو نسخه در CI تست نمی‌شوند.

```bash
composer require "ijeyg/larapayamak:^2.0"
composer audit --locked
```

اگر Composer نسخهٔ قبلی Guzzle را قفل کرده، تغییرات پیشنهادی را با `composer require "ijeyg/larapayamak:^2.0" -W --dry-run` بررسی کنید. نسخهٔ ۲ به Guzzle از 7.17.4 در شاخهٔ ۷ یا از 8.6.4 در شاخهٔ ۸ نیاز دارد.

## ۲. تنظیم درگاه

اگر قبلاً `config/larapayamak.php` را منتشر کرده‌اید، تغییرات [فایل تنظیمات](config/larapayamak.php) را دستی ادغام کنید تا تنظیمات اختصاصی شما باقی بماند.

**فراز اس‌ام‌اس** — کلید پنل را در `FARAZSMS_API_KEY` و خط ارسال را در `FARAZSMS_LINE` بگذارید. داخل `gateways`، بخش قدیمی نام کاربری و رمز را با این بخش جایگزین کنید.

```php
'farazsms' => [
    'api_key' => env('FARAZSMS_API_KEY', ''),
    'line' => env('FARAZSMS_LINE', ''),
],
```

اگر مستقیماً نمونه می‌سازید، از `new FarazSms($apiKey, $line)` استفاده کنید. فراخوانی قدیمی سه‌پارامتری کلید را از تنظیمات می‌خواند و رمز قدیمی را نادیده می‌گیرد.

- **SMS.ir** برای هر دو روش ارسال به `SMSIR_TOKEN` نیاز دارد. برای ارسال ساده، `SMSIR_LINE` باید عددی باشد.
- **پیام‌رسان** برای ارسال گروهی از `PAYAMRESAN_LINE` استفاده می‌کند. هر گروه حداکثر ۹۹ گیرنده دارد. نام متغیرهای پترن باید از `p1` تا `p10` باشد.
- **نیک‌اس‌ام‌اس** قالب‌های محلی را از `gateways.niksms.patterns` می‌خواند و متن نهایی را به‌صورت پیامک عادی می‌فرستد.
- **ملی‌پیامک و فراپیامک** مقادیر پترن را به ترتیب آرایه می‌فرستند. ترتیب متغیرهای قالب را حفظ کنید.

## ۳. بررسی قبل از استقرار

اگر تنظیمات کش می‌شوند، `php artisan config:cache` را اجرا و پردازشگرهای صف را مجدداً راه‌اندازی کنید. مقدار `success` نشان می‌دهد درگاه درخواست را پذیرفته است. برای تأیید تحویل، وضعیت پیام را در پنل بررسی کنید.

شمارهٔ نامعتبر، ارسال کل فهرست را متوقف می‌کند. خطاهای ۴۲۹ و ۵۰۲ را هم در برنامه مدیریت کنید. اگر پاسخ در مهلت مقرر نرسید، پیش از تلاش مجدد وضعیت درخواست را در پنل بررسی کنید تا پیام تکراری ارسال نشود.

---

# Upgrading from 1.x to 2.0

No database migration is required. Keep the previous Composer files and a secure backup of the gateway configuration for rollback.

1. Check your environment. The tested minimums are Laravel 12.77 with PHP 8.2 or Laravel 13.46 with PHP 8.3. Laravel 10 and 11 remain installable under the package constraints but are outside CI.
2. Run `composer require "ijeyg/larapayamak:^2.0"` and `composer audit --locked`. If a locked Guzzle version blocks the upgrade, preview dependency changes with `composer require "ijeyg/larapayamak:^2.0" -W --dry-run`. The supported Guzzle ranges are `^7.17.4 || ^8.6.4`.
3. Merge [the package configuration](config/larapayamak.php) into your published copy. For FarazSMS, replace the username and password with the `api_key` entry shown above. Set `FARAZSMS_API_KEY` and `FARAZSMS_LINE`. Use `new FarazSms($apiKey, $line)` for direct construction. The legacy three-argument constructor reads the API key from configuration.
4. Check [gateway-specific settings](README.md#sending-and-upgrades). Keep PayamResan batches at 99 recipients or fewer and use `p1` through `p10` as template keys. Preserve the order of MeliPayamak and FaraPayamak template arguments.
5. Rebuild cached configuration with `php artisan config:cache` if applicable and restart long-running workers. Test a controlled recipient before resuming bulk traffic.

The send methods still return `JsonResponse`. A single invalid recipient rejects the whole list. Handle rate limits (429) and upstream failures (502). Direct HTTP client users should catch `Ijeyg\Larapayamak\Exceptions\SmsTransportException` for non-2xx responses or invalid JSON. Check the provider status before retrying a timeout. A successful response indicates acceptance only.
