# Smart Vet

My part (ddw) of the MyBledi group project: pet owners manage their animals and book
appointments, veterinarians get managed from the back office.

## Folder structure

- `index.php` — entry point, redirects to the front office home page.
- `config/` — `config.php` (your DB credentials) and `Database.php` (the PDO connection, one class, reused everywhere).
- `models/` — one class per table: `AnimalModel`, `VeterinaireModel`, `RendezVousModel`. Only these classes run SQL queries.
- `controllers/` — one class per entity: reads the form, checks the business rules, calls the model.
- `views/frontoffice/` and `views/backoffice/` — the pages people actually open (`home.php`, `pets.php`, `appointments.php`, `vets.php` back office only).
- `views/partials/` — the shared nav/footer and the reusable list/form pieces used by both offices.
- `assets/` — `css/theme.css` (the MyBledi colors), `js/validate.js` (small client-side checks).
- `smart_vet.sql` — run this once in phpMyAdmin/MySQL to create the `smart_vet` database.

There is no `user/` folder: this module has no login, pet owners just type their name
when they add a pet or book an appointment.

## Setup

1. Import `smart_vet.sql` into MySQL.
2. Edit `config/config.php` with your DB host/user/password.
3. Open `index.php` (or `views/frontoffice/home.php`) through a PHP server (XAMPP/WAMP, or `php -S localhost:8000`).

## What's implemented

- Full CRUD on **Animal** and **Rendez-vous** (appointments), linked by a JOIN (`RendezVousModel::allWithDetails()`).
- Basic CRUD on **Veterinaire** (back office), needed to book appointments.
- Simple business rules: required fields, allowed type/specialty/status lists, age 0-60, valid email, date not in the past.
- Advanced business rules: a veterinarian can't be double-booked at the same date+time, and the same animal can't be booked twice the same day.
- Adoption, stores and support tickets are still static placeholders (same tables exist in `smart_vet.sql`, just no model/controller/view yet).
