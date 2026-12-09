# Smart Lost & Found (mybledi)

Simple PHP + MySQL Lost & Found platform (XAMPP).

## Features
- User accounts: register / login / logout (session + password hash)
- Roles: **user** (normal) and **admin**
- Admin backoffice: dashboard, manage items, manage users, manage messages
- Report lost/found items, edit/delete own items (admin can manage all)
- Mark item as returned
- Messages on item details (logged-in users)
- Search/filter by type, category, keyword
- Languages: English / Français / العربية (RTL)
- Dark / Light mode
- mybledi branding/logo

## Database
Database: `lost_and_found`
Tables:
- `USERS(user_id, full_name, email, password_hash, role, created_at)`
- `CATEGORIES(category_id, name)`
- `ITEMS(item_id, user_id, category_id, type, title, description, location, item_date, status, contact, created_at)`
- `MESSAGES(message_id, item_id, sender_id, content, created_at)`

> Note: `password_hash`, `role`, `created_at` were added to `USERS` to support login/admin (minimal extension of the requested schema).

## Run (XAMPP)
1. Start Apache + MySQL.
2. Project: `D:\9raya\projet2eme1eresem\smart lost and found`
3. URL junction: `htdocs\smart-lost-and-found`
4. Import:
   ```powershell
   Get-Content .\sql\schema.sql | & "D:\9raya\projet2eme1eresem\hhhhhhhhhhhhhhhhhhhhhaaaaasdadsadad\mysql\bin\mysql.exe" -u root
   Get-Content .\sql\seed.sql   | & "D:\9raya\projet2eme1eresem\hhhhhhhhhhhhhhhhhhhhhaaaaasdadsadad\mysql\bin\mysql.exe" -u root
   ```
5. Open: `http://localhost/smart-lost-and-found/index.php`

## Demo accounts
- Admin: `admin@mybledi.tn` / `admin123`
- User: `ahmed@example.com` / `user123`
