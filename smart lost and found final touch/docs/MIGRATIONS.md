# Migration Guide (Smart Lost & Found)

## Rules

1. All migrations are **additive only** (`CREATE TABLE IF NOT EXISTS`, `ALTER TABLE ... ADD COLUMN`).
2. Never re-import `sql/schema.sql` or `database.sql` over live data.
3. `tools/migrate.php` reads `sql/migrations/*.sql` in filename order, skips filenames
   already recorded in `MIGRATIONS`, and records each applied file.
4. Never drop existing tables or columns; cleanup hooks remove dependent rows before
   deleting an item or user so no orphan rows remain.

## Current migrations (001–005 applied)

| # | File | Schema changes |
|---|---|---|
| 001 | `001_item_attributes_and_matches.sql` | Adds `brand`, `color`, `marks` to `ITEMS`; creates `ITEM_MATCHES` (unique `lost_item_id` + `found_item_id`) and `MIGRATIONS` |
| 002 | `002_notifications.sql` | Creates `NOTIFICATIONS` (`type`, `item_id`, `actor_id`, `message_key`, `message_args`, `is_read`) |
| 003 | `003_item_images.sql` | Creates `ITEM_IMAGES` (`item_id`, `file_name`, `sort_order`) |
| 004 | `004_message_reads.sql` | Creates `MESSAGE_READS` (`message_id`, `user_id`, `read_at`) |
| 005 | `005_reports_claims.sql` | Creates `ITEM_REPORTS` and `ITEM_CLAIMS` with status enums and review timestamps |

## Applying migrations on an existing database

```powershell
$php = "D:\9raya\projet2eme1eresem\hhhhhhhhhhhhhhhhhhhhhaaaaasdadsadad\php\php.exe"
& $php "tools\migrate.php"
& $php "tools\rebuild_matches.php"
```

`tools/rebuild_matches.php` recomputes `status='suggested'` rule-based matches from the
current `ITEMS` rows and preserves user-dismissed pairs.

## Verifying applied state

```powershell
$mysql = "D:\9raya\projet2eme1eresem\hhhhhhhhhhhhhhhhhhhhhaaaaasdadsadad\mysql\bin\mysql.exe"
& $mysql --protocol=TCP -h 127.0.0.1 -P 3306 -u root -D lost_and_found -e "SELECT * FROM MIGRATIONS; SHOW TABLES;"
```

## Adding a future migration

1. Create `sql/migrations/006_<name>.sql` with idempotent, additive DDL only.
2. Run `tools/migrate.php`; it will apply only the new file.
3. Add any new UI labels to all three arrays (`en`, `fr`, `ar`) in `core/lang.php`.
4. Lint all PHP files with `php -l`, run HTTP smoke tests (including CSRF rejection),
   and check EN/FR/AR + RTL + dark/light in the browser before committing.
