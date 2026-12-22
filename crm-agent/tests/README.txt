Development tests (never install this source tree on a public WordPress site).

Run on a CLI machine with PHP 7.4+ / OpenSSL; PHP DOM and pdftotext are optional
for fixture extraction checks. Node and Python 3 are required for other checks.
python3 tests/generate_fixtures.py tests/fixtures
php tests/knowledge116.test.php tests/fixtures
php tests/security119.test.php
php tests/credentials118.test.php
php tests/browser-ai.test.php
php tests/free-router.test.php
node tests/admin118.test.js
node tests/browser-ai.test.js

Staging integration:
- Reproduce attacker lockout using two distinct valid session tokens and one
  email. Five incorrect attacker attempts must not consume victim attempts;
  correct victim code should succeed. Replay the same code in parallel and
  expect exactly one success and 400/401/409/429 for ordinary losing requests.
- Send 35 new sessions behind a shared IP; all should start within an unused
  120/hour bucket. Test an explicitly trusted reverse proxy with distinct
  X-Forwarded-For chains. Direct clients cannot spoof the header.
- Enable Turnstile with real site credentials. Missing, expired, replayed,
  wrong-host and wrong-action tokens must fail; valid tokens can send one code.
- Seed expired and active sessions/OTP/rate-limit rows, run manual cleanup and
  WP-Cron; active rows and conversation history must survive.
- Request verified personal-data export/erasure using two synthetic customers.
  Pause widgets and test checkout; test no commercial records vs retained
  quotes/payments/projects. Verify another customer's records are unchanged.
- Try refused backup and document downloads: expect 4xx; valid owner requests
  still work. Check PHP log for submenu registration warnings.
- Install production ZIP, verify no tests, fixture files, source notes or
  readme files are under public web root. Test in-place upgrade from 1.1.8.

node tests/captcha119.test.js
For database-backed REST regression on a disposable empty install: CRMA119_DISPOSABLE=YES wp eval-file tests/wp-staging119.php (run from a local copy of the development source, outside webroot). Never run on a live site.

Version 1.2.2 regression additions:
php tests/agent122.test.php
php tests/integrations122.test.php
node tests/chat122.test.js
GitHub Actions runs the full PHP/JS suite and disposable WordPress/MySQL REST test
before creating a release. This is a mocked Gemini transport, not a live-provider test.
On staging, also activate and test each actual configured provider; verify approved
document excerpts and multi-turn replies, local-only opt out, stale-cache
configuration, rejected provider response, OTP delivery, payment test mode,
Site Kit/GA4/GSC/Drive access, widget styling and historical message access.
