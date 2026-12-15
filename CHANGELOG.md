# Changelog

## [2.0.0](https://github.com/ijeyg/larapayamak/compare/v1.1.1...v2.0.0) — 2026-12-15

Read the [upgrade guide / راهنمای ارتقا](UPGRADING.md) before deploying.

### Breaking changes

- FarazSMS requires `FARAZSMS_API_KEY` and `FARAZSMS_LINE`. Replace the username and password in any published configuration.
- A malformed recipient now rejects the whole request. PayamResan accepts up to 99 recipients per batch and template keys `p1` through `p10`.
- Direct HTTP client calls throw `SmsTransportException` for non-2xx responses and invalid JSON. Gateway methods still return `JsonResponse`. Check for HTTP 429 and 502 as well as 400 and 500.

### Added

- Laravel 12.77+ on PHP 8.2+ and Laravel 13.46+ on PHP 8.3+. Existing Laravel 10 and 11 constraints remain available for legacy applications.
- Custom providers through `GatewayManager::extend()`, local NikSms templates and configurable HTTP timeouts.
- Optional message IDs, batch IDs, warnings and PayamResan trace IDs for tracking gateway acceptance.

### Fixed and hardened

- Normalize Iranian mobile numbers, including Persian and Arabic digits, while preserving leading zeros in pattern values.
- Resolve the default gateway at send time and honor the requested gateway even when the default configuration is invalid.
- Use HTTPS for NikSms, remove credentials from PayamResan template URLs, disable HTTP redirects and redact credentials in provider diagnostics.
- Update dependencies and run Composer audit, PHPStan, Pint and request-level tests across Laravel 12 and 13.
