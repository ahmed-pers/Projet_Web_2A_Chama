# Smart Lost & Found (mybledi)

Modern Gold & White PHP + PDO + MySQL Lost & Found platform (XAMPP).
No framework and no rewrite: the original `USERS`, `CATEGORIES`, `ITEMS`, and `MESSAGES`
schema and existing URLs remain compatible.

## Features

### Core
- User accounts: register / login / logout (session + `password_hash`)
- Roles: **user** and **admin**; admin backoffice with side navigation
- Report lost/found items, edit/delete own items (admin can manage all)
- Mark an item as returned
- Messages on item details (logged-in users)
- EN / FR / AR with Arabic RTL, dark / light mode, responsive layout
- mybledi branding with Gold `#C49A45`, Light Gold `#E2C47C`, White, Ivory, Dark Text, Secondary Text

### Phase 2 — Search & Dashboard
- Advanced search on `list`: keyword, type, category, location, date range (`date_from`/`date_to`), status, sort (`newest`, `oldest`, `relevance`)
- Backward-compatible `?action=lost` / `?action=found` aliases
- Filtered result/back/detail/message links preserve active filters
- Real `?action=dashboard` with personal stats, recent activity, and filtered links

### Phase 3 — Explainable Rule-Based Matching
- Fixed, transparent scoring rules (category, title tokens, location, date, brand, color, distinguishing marks) — **not AI/ML**
- `?action=matches` and `#matches` on item details show a 0–100 score and translated reasons
- Users can dismiss a suggestion (`match_dismiss`); dismissed pairs stay dismissed on rebuild
- `core/matching.php` + `models/Match.php`; `tools/rebuild_matches.php` backfills suggestions

### Phase 4 — In-App Notifications
- Header bell with unread badge, `?action=notifications`, mark one/all as read
- Notifications for new matches, new messages, item returned, and new ownership claims
- Stored as `message_key` + JSON `message_args` and rendered through `tf()` in EN/FR/AR

### Phase 5 — Validated Item Photos
- Up to 4 images per item (JPG, PNG, GIF, WebP; 3 MiB each), validated by `getimagesize()` + `finfo` MIME
- Safe random filenames, `uploads/.htaccess` blocks script execution and directory listing
- Cover thumbnails on cards, detail gallery, and edit-page photo removal

### Phase 6 — Conversations & Read Receipts
- `?action=messages` lists conversation threads with last message and unread counts
- Per-user read receipts (`MESSAGE_READS`), auto-mark on detail visit, explicit mark-as-read button

### Phase 7 — Trust & Safety
- Report an item (`report_item`) with reason and details; duplicate/open-report limits
- Claim ownership (`claim_item`) with proof; admin review approves and marks the item returned
- Admin sections `reports` and `claims` with status actions, badges, and notifications
- Security headers: `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`

### Phase 8 — Admin Analytics
- Extended KPI cards (return rate, suggested matches, open reports, pending claims)
- `?action=admin&section=stats`: CSS bar charts for category, monthly activity, locations, status
- Top contributors, top rule-based matches, trust & safety overview

## Database & Additive Migrations

Database: `lost_and_found`. Original tables:

- `USERS(user_id, full_name, email, password_hash, role, created_at)`
- `CATEGORIES(category_id, name)`
- `ITEMS(item_id, user_id, category_id, type, title, description, location, item_date, status, contact, created_at)`
- `MESSAGES(message_id, item_id, sender_id, content, created_at)`

> `password_hash`, `role`, `created_at` were added to `USERS` to support login/admin.

All later features use **additive-only** SQL migrations in `sql/migrations/`, tracked in
the `MIGRATIONS` table by `tools/migrate.php` (applied files are skipped):

| Migration | Adds |
|---|---|
| `001_item_attributes_and_matches.sql` | `brand`, `color`, `marks` on `ITEMS`; `ITEM_MATCHES`; `MIGRATIONS` |
| `002_notifications.sql` | `NOTIFICATIONS` |
| `003_item_images.sql` | `ITEM_IMAGES` |
| `004_message_reads.sql` | `MESSAGE_READS` |
| `005_reports_claims.sql` | `ITEM_REPORTS`, `ITEM_CLAIMS` |

**Important:** Never re-import `sql/schema.sql` or `database.sql` over a live database —
they describe the original baseline and would not be safe to run on populated data.
For a fresh install, import the baseline once and then run the migration runner:

```powershell
& "D:\9raya\projet2eme1eresem\hhhhhhhhhhhhhhhhhhhhhaaaaasdadsadad\php\php.exe" tools\migrate.php
& "D:\9raya\projet2eme1eresem\hhhhhhhhhhhhhhhhhhhhhaaaaasdadsadad\php\php.exe" tools\rebuild_matches.php
```

All new UI strings live in `core/lang.php` (`en`, `fr`, `ar`) and `tf()` formats stored keys with arguments.

## Run (XAMPP)

1. Start Apache + MySQL.
2. Project: `D:\9raya\projet2eme1eresem\smart lost and found`
3. URL junction: `htdocs\smart-lost-and-found`
4. Import baseline SQL once (`sql/schema.sql`, `sql/seed.sql`), then run `tools\migrate.php`.
5. Open: `http://localhost/smart-lost-and-found/index.php`

## Demo accounts

- Admin: `admin@mybledi.tn` / `admin123`
- User: `ahmed@example.com` / `user123`
- User: `sara@example.com` / `user123`

## Architecture note

`index.php` is a single PHP + PDO front controller that loads `controllers/AppController.php`,
which is the authoritative runtime source. The `views/*.php` files are thin reference
wrappers kept for the original MVC-style folder layout and are not included at runtime.
