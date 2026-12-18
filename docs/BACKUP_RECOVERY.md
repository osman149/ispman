# Backup & Recovery (Phase 7)

## What is backed up

`App\Services\BackupService` writes `storage/backups/bol-YYYYMMDD-HHMMSS-xxxxxxxx.sql.gz`. It is a logical MySQL dump produced without `mysqldump`, so it works on cPanel shared hosting. It contains every base table: `CREATE TABLE`, `DROP TABLE IF EXISTS` guards and batched `INSERT` statements. Optional append-only triggers are not included in the dump; `bin/restore.php` re-applies them.

**Not included:** `config/env.php`, uploaded documents, `storage/` caches/logs, and files outside the database. Back those up separately. `config/env.php` contains the AES key needed to decrypt stored router passwords and integration secrets — keep a private copy with the backup set.

## Schedule

Default cron:

```cron
0 0 * * * /usr/local/bin/php /home/USER/bol/bin/backup.php
```

`backup.keep` in `config/app.php` controls retention (default 14). The backup folder is protected by `.htaccess` but files should also be copied off-server (3-2-1 rule: three copies, two media, one off-site).

## Verify a backup without restoring

```bash
php bin/verify_backup.php storage/backups/bol-20261218-120000-abcdef12.sql.gz
```

The verifier checks the gzip stream, BOL header/footer, `FOREIGN_KEY_CHECKS=0`, table count, required core tables, DROP guards and that every INSERT targets a declared table. It prints the file size and SHA-256. It does not touch the database.

## Restore drill (throwaway database)

Never run a restore drill against production. Use a separate checkout whose `config/env.php` points to `bol_restore_test` (name must end in `_test`), or temporarily switch the main install during a maintenance window.

1. Create an empty database and point the test checkout at it.
2. Copy the backup file into that checkout's `storage/backups/`.
3. Verify it: `php bin/verify_backup.php <file>`.
4. Restore:

   ```bash
   php bin/restore.php storage/backups/<file>.sql.gz --yes
   ```

   This is destructive: it drops and recreates every table in the configured database, then re-applies optional trigger migrations.

5. If the backup is older than the deployed code, apply pending migrations:

   ```bash
   php bin/migrate.php --seed
   ```

6. Verify the restored data:

   ```bash
   php bin/system_check.php --runtime
   php tests/static_check.php
   ```

   In **Settings → System check**, confirm ledger balance, audit chain, reconciliation checks and backup timestamp.

7. Spot-check known records: one customer, one invoice, one payment, one ticket and one router. Confirm encrypted fields still decrypt with the preserved `app_key`.

## Restore checklist

- [ ] Backup verified before the drill.
- [ ] Target database name ends in `_test` or is explicitly approved for destructive restore.
- [ ] `config/env.php` (with the original encryption key) is in place.
- [ ] Restore completed without PDO errors.
- [ ] Migrations/seeder run if code is newer than the backup.
- [ ] Runtime health checks green.
- [ ] Spot-check records and PDF generation.
- [ ] Drill result recorded with date, file SHA-256 and restore duration.

## Failure recovery

If a restore fails midway, restore again from the same verified file; the dump is idempotent because every table is dropped first. Check `storage/logs` and the PHP error log for the failing statement. If the optional triggers could not be re-applied, check the database user's `TRIGGER` privilege — financial rows remain protected by application invariants and `LedgerService` validation even without them.
