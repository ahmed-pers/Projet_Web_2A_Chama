# Smart Vet

My part (ddw) of the MyBledi group project: pet owners manage their animals and book
appointments, veterinarians get managed from a real, login-protected admin back office,
and the whole site (colors, fonts, support contact) can be restyled from that back office
without touching any code.

Files go directly into `frontoffice/` and `backoffice/`, next to the rest of the team's
pages, because that's the project's shared convention (same filename in both folders,
as seen in the team's `services.php` which links to `frontoffice/Smart_Vet.html`).
Nothing in this module renames or touches the team's own files (`index.php`,
`services.php`, the other modules' folders) - it only adds to `frontoffice/`,
`backoffice/` and a few project-root folders of its own (`config/`, `models/`,
`controllers/`, `views/`, `helpers/`, `assets/`, `uploads/`).

## Folder structure

- `config/` - `config.php` (your Oracle connection details) and `Database.php` (the PDO connection).
- `models/` - one class per table (`AnimalModel`, `VeterinaireModel`, `RendezVousModel`, `SupportModel`, `SettingsModel`, `AdminModel`). Only these classes run SQL.
- `controllers/` - one class per feature: reads the form, checks the business rules, calls the model.
- `helpers/` - `Uploader.php` (photo uploads), `Mailer.php` (real emails), `SmsSender.php` (SMS - see honesty note below).
- `frontoffice/` - `Smart_Vet.html` (role picker), `owner.html`, `vet.html` (the two spaces), plus `pets.php`, `appointments.php`, `support.php`.
- `backoffice/` - `login.php`, `dashboard.php`, `pets.php`, `appointments.php`, `vets.php`, `messages.php`, `settings.php`. Everything except `login.php` requires an admin session.
- `views/partials/` - shared nav/footer (one version for the front office, a different sidebar-style one for the back office) and the reusable list/form pieces.
- `assets/` - `css/theme.css`, `js/validate.js`.
- `uploads/animals/`, `uploads/vets/` - pet and veterinarian photos land here.
- `smart_vet_oracle.sql` - run this once to create every table (see below).
- `smart_vet.sql` - the same database, but for MySQL. Kept only as a reference, not used now that the project runs on Oracle.
- `router.php` - only needed if you run the project with `php -S` instead of XAMPP (see "Running the site").

## Setup (Oracle Database)

**1. Create a database user for this project**

Open SQL*Plus or SQL Developer, connect as `sys` (or `system`) "as sysdba", then run:
```sql
ALTER SESSION SET CONTAINER = XEPDB1;
CREATE USER smart_vet IDENTIFIED BY change_me;
GRANT CONNECT, RESOURCE, UNLIMITED TABLESPACE TO smart_vet;
```
(`XEPDB1` is the default pluggable database name for Oracle Database XE - adjust if yours is named differently.)

**2. Create the tables**

Connect as that new user (`smart_vet` / `change_me`) and run `smart_vet_oracle.sql` as a **script**
(in SQL Developer: the "Run Script" button / F5, not "Run Statement" / F9 - the file has many
statements including PL/SQL blocks). This also creates the default admin account and the
site settings row.

**3. Edit `config/config.php`** with the real host/port/service name/user/password if they differ
from the defaults.

**4. Install the PHP driver for Oracle (`pdo_oci`)**

This is the part that trips people up: standard PHP/XAMPP installs do **not** come with
Oracle support built in, unlike MySQL. You need:
- Oracle Instant Client (Basic + SDK packages, matching 32/64-bit to your PHP) - unzip it somewhere like `C:\oracle\instantclient` and add that folder to your Windows PATH.
- A `php_pdo_oci.dll` (and usually `php_oci8.dll`) matching your exact PHP version, thread-safety (TS/NTS) and architecture - these come from PECL/windows.php.net, not from a default XAMPP install.
- Enable it in `php.ini`: `extension=pdo_oci`, then restart Apache.

Check it worked with:
```bash
php -m | findstr oci
```

## Running the site

**Recommended: XAMPP (this is what makes colors/fonts/support info editable on the home,
owner and veterinarian pages, through `frontoffice/.htaccess`):**

1. Copy the whole `MyBledi` folder into `C:\xampp\htdocs\`.
2. Start **Apache** from the XAMPP Control Panel.
3. Open `http://localhost/MyBledi/frontoffice/Smart_Vet.html`.

**Alternative: PHP's built-in server (`php -S`)**

PHP's built-in server ignores `.htaccess` files completely, so without extra help it would send
`Smart_Vet.html` / `owner.html` / `vet.html` to the browser as raw, un-run PHP source instead of
a web page. `router.php` (at the project root) fixes exactly that - always launch the server
with it:
```bash
cd MyBledi
php -S localhost:8000 router.php
```
then open `http://localhost:8000/frontoffice/Smart_Vet.html`. (Launching `php -S` *without*
`router.php` only works correctly for the `.php` pages, not the 3 `.html` ones - always include it.)

## Signing in to the back office

The back office is no longer open to anyone who finds the URL. A small ⚙️ icon in the
footer of the home page (`frontoffice/Smart_Vet.html`) links to `backoffice/login.php`.

**Default admin account** (created by `smart_vet_oracle.sql`):
- **Username:** `admin`
- **Password:** `SmartVet2026!`

To change the password later, generate a new hash and update the row by hand:
```bash
php -r "echo password_hash('your-new-password', PASSWORD_BCRYPT);"
```
then in SQL Developer: `UPDATE admin_user SET password_hash = '<paste the hash>' WHERE username = 'admin';`

## What's implemented

- **Full CRUD** on Pets, Veterinarians and Appointments, in both offices, with photo upload
  (JPG/PNG/WEBP/GIF, 3 MB max) on pets and veterinarians.
- **Real admin login** (`backoffice/login.php`), session-protected back office (every page
  under `backoffice/` redirects to the login page if you're not signed in).
- **A real support inbox**: `frontoffice/support.php` lets a visitor write in and choose to be
  answered by email or by phone. Every message lands in `backoffice/messages.php`, where you
  can reply - the reply is always saved in the database either way, and:
  - an **email** reply is actually sent through PHP's `mail()` (see "Make the support email
    really send" below for the one-time setup XAMPP needs),
  - a **phone/SMS** reply is saved and shown to you to copy, with an honest note that no SMS
    gateway is connected automatically (see "About SMS" below - this is the one thing that
    genuinely needs a paid service I can't create for you).
- **Site-wide settings page** (`backoffice/settings.php`): the admin's tagline, support email,
  support phone, 3 brand colors and 2 fonts (heading/body). Every front-office and back-office
  page reads this on every request, so one save updates colors/fonts/contact info everywhere -
  no code to touch.
- A visually separate back office: a dark **sidebar app shell** (Dashboard / Pets / Appointments
  / Veterinarians / Messages / Settings), with its own colors so it never looks like the front
  office's sidebar, so you always know which side you're on. The dashboard shows live counts
  instead of placeholder dashes.
- Modern card-based layouts everywhere (no plain HTML tables), Google Fonts (Poppins/Inter by
  default, changeable from Settings), photo thumbnails, status badges.
- **Left-hand sidebar navigation** on every page, front and back office (no more top navbar) -
  the front-office sidebar also links out to the rest of the team's MyBledi modules (Fix My
  City, Lost and Found, Smart Queue, Smart Sport, Transport).
- **3 languages** (English / Français / العربية): a flag-free EN/FR/AR switcher sits at the
  bottom of every sidebar. The choice is saved in a cookie for a year, so it's remembered next
  visit. Arabic automatically switches the whole layout to right-to-left.
- **Light / dark mode**: a toggle button under the language switcher flips every page between
  a dark theme (default) and a light one, remembered per-browser (`localStorage`), with no
  flash of the wrong theme on reload.
- Business rules: required fields, allowed type/specialty/status lists, age 0-60, valid email,
  date not in the past, a veterinarian can't be double-booked at the same date+time, and the
  same animal can't be booked twice the same day.
- Adoption and stores are still static placeholders on the owner page (same tables exist in
  the SQL file, just no model/controller/view yet - say the word if you want those built too).

## Make the support email really send

XAMPP on Windows has **no mail server installed by default**, so `mail()` silently returns
`false` until PHP is told which SMTP server to use. The easiest free option, a Gmail account:

1. Create (or use) a Gmail account, turn on 2-Step Verification, then create an **App Password**
   (Google Account -> Security -> App passwords).
2. Edit `C:\xampp\sendmail\sendmail.ini`:
   ```ini
   smtp_server=smtp.gmail.com
   smtp_port=587
   auth_username=youraccount@gmail.com
   auth_password=the-16-character-app-password
   force_sender=youraccount@gmail.com
   ```
3. Edit `C:\xampp\php\php.ini`, under `[mail function]`:
   ```ini
   sendmail_path = "\"C:\xampp\sendmail\sendmail.exe\" -t"
   ```
4. Restart Apache.

Once that's done, `helpers/Mailer.php` needs no code change - it already calls the real `mail()`.

## About SMS (the one honest limitation)

Sending a real text message needs a paid SMS gateway account (Twilio, Vonage, or a local
Tunisian provider) - that's something only you can sign up for, since it needs your own
payment details. `helpers/SmsSender.php` is written so a real provider drops in with about
5 minutes of work once you have an account; until then, every "SMS reply" is saved in the
database and shown to you in `backoffice/messages.php` to read and copy, rather than silently
pretending it was sent.

## A note on Oracle vs MySQL in this code

The code was built and fully tested against MySQL first, then adapted for Oracle:
auto-increment ids use `GENERATED ALWAYS AS IDENTITY` instead of `AUTO_INCREMENT`, `ENUM`
columns became plain text with a `CHECK` constraint, and getting a new row's id back after an
`INSERT` uses Oracle's `RETURNING ... INTO` instead of `lastInsertId()`. The login, settings,
messages/reply, dashboard counts and photo-upload (edit) flows were additionally smoke-tested
end-to-end against a SQLite stand-in database in this environment (no Oracle instance is
available here), and all worked correctly. The `RETURNING ... INTO` insert statements
themselves (adding a brand-new pet/vet/appointment/message) follow the exact same pattern
already used elsewhere in this codebase, but could not be run against a real Oracle database
from here - if you hit an error on any of them, paste it here and we'll fix it together.
