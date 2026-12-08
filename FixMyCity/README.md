# FIXMYCITY – reports module

Citizens report a city problem (photo + location + category). The category routes the report
to a department. Stack: PHP (OOP, MVC, PDO), MySQL, HTML/CSS/JS. Single entry point: `index.php?action=...`

## Run
1. Put the repository in `xampp/htdocs/` (the portal `services.php` sits next to this `FixMyCity/` folder), start Apache + MySQL.
2. Import `config/fixmycity.sql` in phpMyAdmin (creates the DB, the tables, seed departments/categories and 2 dev users).
   Already imported an older version? Re-import it: every table uses `IF NOT EXISTS`, so nothing is lost.
   Also run `config/admin_password_update.sql` once if `admin1` still has the old password.
3. Put `logo.png` in `assets/imgs/` and your background images in `assets/backgrounds/` (already included).
4. Open the site through the portal: `http://localhost/<repo>/` (sign in or create an account, then choose a service).
   FixMyCity directly: `http://localhost/<repo>/FixMyCity/index.php`
5. Test accounts:
   - front office: `user1` / `User@1234`
   - back office: `http://localhost/<repo>/FixMyCity/index.php?action=admin_login` with email `admin1@example.com`
     and the numeric password `123456` (6 to 12 digits).
6. Password reset sends a one-hour link with PHP `mail()`. Configure a local mail transport for delivery;
   when developing on `localhost` without mail configured, the reset form opens directly after submission.

## Structure
- `index.php` session config, security headers, router
- `config/database.php` shared (Database::getConnexion()); `config/fixmycity.sql`
- `models/` ReportModel, CategoryModel (attributes + getters/setters + fromArray, no SQL)
- `controllers/ReportController.php` report/category logic; `controllers/AdminLoginController.php` back office login
- `user/` registration, login, logout, password reset (`AuthController.php`, `auth.php`)
- `views/frontoffice`, `views/backoffice` display only, every value through htmlspecialchars()
- `assets/` css, js, imgs, backgrounds, `vendor/leaflet` (map); `uploads/` report photos

## Sign-in rules
- Everything in the front office needs a signed-in account; visitors land on the sign-in page.
- Back office pages (`admin_*`) are for the `admin` role. Anyone else is sent to the admin login form.
  An admin can also sign in from the normal form: the navbar then shows a "Back office" button.
- The navbar "All services" link goes back to the portal (`../services.php`); "Log out" ends the session.

## CRUD
| | Front office | Back office |
|---|---|---|
| Report | Create, Read (all / mine), Update + Delete own report while pending | Read all (join), Update status, Delete any |
| ProblemCategory | Read (select) | Create, Update, Delete (blocked if used) |
Department = seeded data (join: report -> problem_category -> department).

## Business rules
Simple: photo required (finfo, jpg/png/webp, 5 MB, random name); category must exist; description <= 500;
address OR coordinates in range; edit/delete only own reports while pending; category names unique;
a category with reports cannot be deleted.
Advanced: (1) status workflow pending -> in_progress -> resolved, no going back;
(2) automatic routing category -> department -> contact_email (shown on forms and in the back office);
(3) points and rank computed in PHP: 10 points per report in_progress/resolved, ranks by thresholds (Uninvolved 0, First Voice 10, Report Rookie 50, Issue Scout 150, Community Watch 300), no extra column.

## Security
`index.php` configures secure sessions, 30-minute inactivity expiry and security headers. The CSP only allows
scripts from `'self'`: no inline `<script>` or `onclick` in the views. The database schema includes
`password_reset` tokens (hashed, one hour).
