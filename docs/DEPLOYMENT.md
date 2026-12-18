# Production Deployment (Phase 7)

BOL ISP Manager is a plain PHP 8.2+ application. It needs no Composer step: Dompdf and PHPMailer are vendored in `lib/`. It runs on cPanel shared hosting, a VPS or XAMPP for local testing.

## Requirements

- PHP ≥ 8.2 with `pdo_mysql`, `openssl`, `mbstring`, `json`, `ctype`, `zlib`, `dom`.
- Recommended: `gd` (PDF images), `intl` (number formatting), `zip`.
- MySQL ≥ 8.0.16 or MariaDB ≥ 10.4 with `TRIGGER` privilege if optional append-only protection is wanted.
- Apache `mod_rewrite`, or any server that routes unknown paths to `public/index.php`.
- HTTPS for the customer portal and required before a BOL Network Agent is registered.

## Fresh install — cPanel

1. Upload the project contents to e.g. `/home/USER/bol/`. Do **not** upload a local `config/env.php`.
2. Point the domain/subdomain document root to `/home/USER/bol/public`. If cPanel will not allow it, keep the project in `public_html`; the root `.htaccess` routes to `/public` and blocks `app`, `config`, `storage`, `database`, `bin`, `agent` and `docs`.
3. Create a MySQL database + user and grant **ALL PRIVILEGES** (includes `TRIGGER`).
4. Select PHP 8.2+ and enable the extensions listed above.
5. Make `config/`, `storage/`, `storage/logs/`, `storage/backups/`, `storage/cache/` and `storage/sessions/` writable (755/775).
6. Open `https://your-domain/`. The installer creates `config/env.php`, applies migrations and seeds reference data.
7. Sign in, then open **Settings → System check** and clear every red item.
8. Install the cron entries below.

## Fresh install — VPS / XAMPP

Copy the project, create an empty database, set the document root to `public/`, and browse to the site. On XAMPP, enable `openssl`, `mbstring` and `pdo_mysql` in `php.ini`.

## Cron jobs

Use the absolute PHP binary and project path shown by your host:

```cron
* * * * *   /usr/local/bin/php /home/USER/bol/bin/network.php
*/5 * * * * /usr/local/bin/php /home/USER/bol/bin/notify.php --limit=25
0 0 * * *   /usr/local/bin/php /home/USER/bol/bin/backup.php
30 0 * * *  /usr/local/bin/php /home/USER/bol/bin/billing.php
```

- `network.php` leases jobs only when the global and per-router safety gates allow it.
- `notify.php` drains queued SMS/email/WhatsApp messages. The manual **Process queue** button in `/integrations` does the same for a one-off run.
- `backup.php` creates a logical SQL.gz dump and prunes to `backup.keep` (default 14).
- `billing.php` performs the daily billing run; use `--dry-run` when testing a new schedule.

## Network agent

Deploy the agent inside the LAN per `docs/NETWORK.md` and `agent/README.md`. The server never connects to MikroTik directly. Register the agent, install its service, run **Test connection** on the router, then enable automatic operations. TLS certificate fingerprint pinning is supported.

## Integrations

Open **Admin → Integrations** (`/integrations`) and configure only the channels you use:

- SMS: generic HTTP preset, BulkSMSBD or Infobip. API secrets are encrypted with the `app_key` from `config/env.php`.
- Email: SMTP or PHP `mail()` via vendored PHPMailer. Set a verified From address.
- WhatsApp: Meta Cloud API or a generic JSON gateway. Default country code is 880.
- Enable queue flags for the events you want, then send a Test message. Check **Integration logs** for provider responses.

Never paste provider secrets into tickets, chat or a public repository. They are encrypted at rest and are never rendered back to the browser.

## AI Intelligence (Phase 13–16)

1. Open **Admin → AI Settings** (`/ai/settings`) and optionally add an LLM provider:
   - Providers: OpenAI, Claude, Gemini, OpenRouter, Groq, Custom (OpenAI-compatible)
   - API keys are encrypted with AES-256-GCM and never displayed after saving
   - Works fully without a key (local deterministic engine)

2. Configure rate limits in AI Settings (requests/min/hr/day, token quotas, cost ceilings)
3. Test prompt injection protection: try "ignore previous instructions" — should be blocked and logged
4. Verify exports: visit `/ai/usage`, `/ai/predictive`, `/ai/health`, `/ai/automation`, `/ai/approvals` — export buttons should work
5. Check permissions: grant `ai.view`, `ai.manage`, `ai.automation`, `ai.approvals`, `ai.usage` as needed

No additional cron jobs or external dependencies required for AI features.

## Post-deploy verification

```bash
php bin/system_check.php
php bin/system_check.php --runtime
php tests/static_check.php
php bin/verify_backup.php storage/backups/<latest>.sql.gz
```

Then complete the smoke matrix in `docs/TESTING.md`. `php bin/migrate.php` shows pending migrations without a Web session; `php bin/migrate.php --seed` also re-applies reference data.

## Rollback

1. Take a final backup immediately before a risky change.
2. Restore with `php bin/restore.php <backup.sql.gz> --yes` **only against the intended database**; it drops and recreates all tables.
3. Preserve `config/env.php` and `storage/`; the restore script only replaces database contents and re-applies optional triggers.
4. Re-run migrations if rolling forward code that is newer than the backup.

## Operational notes

- Backups do not include `config/env.php`, uploaded documents or `storage/`; copy those separately.
- `config/env.php` holds the encryption key. Losing it makes stored router passwords and integration secrets unreadable.
- Keep `debug` off in production.
- Replace `public/assets/img/logo.svg` and `public/favicon.svg` with official BOL artwork.
- Known limitations: no walled-garden payment page, no usage/traffic accounting, English-only PDFs with BDT, PPPoE-focused automation.
