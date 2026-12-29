# MyBledi — City Services Portal

MyBledi brings community and city services together in one PHP website. The portal links to independent service modules for city reports, lost and found items, public queues, transport, pet care, and sports.

## Services

| Service | What it does | Entry point |
| --- | --- | --- |
| FixMyCity | Submit and track local problem reports. | [`FixMyCity/index.php`](FixMyCity/index.php) |
| Smart Lost & Found | Publish lost or found items, browse reports, view map locations, and receive rule-based match suggestions. | [`lost-and-found/index.php`](lost-and-found/index.php) |
| Smart Queue | Browse public services and take or follow a queue ticket. | [`smart-queue/index.php`](smart-queue/index.php) |
| Transport | Browse vehicles and transport services. | [`frontoffice/transport.php`](frontoffice/transport.php) |
| Smart Vet | Manage pets, appointments, and veterinarian information. | [`smart-vet/frontoffice/smart-vet.php`](smart-vet/frontoffice/smart-vet.php) |
| Smart Sport | Open the sports service pages. | [`frontoffice/smart-sport.php`](frontoffice/smart-sport.php) |

The portal home is [`services.php`](services.php). The root [`index.php`](index.php) opens the FixMyCity sign-in page.

## Requirements

- Apache and PHP 8 or later
- MySQL with the PHP PDO MySQL driver for modules that use MySQL
- Oracle Database and PHP PDO OCI for Smart Vet (see its setup guide)
- XAMPP is the easiest way to run the project locally on Windows

## Run locally with XAMPP

1. Place this repository in `C:\xampp\htdocs\Projet_Web_2A_Chama`.
2. Start Apache and the database services required by the modules you want to use.
3. Open [http://localhost/Projet_Web_2A_Chama/services.php](http://localhost/Projet_Web_2A_Chama/services.php).
4. Use the service links to open a module.

Each module has its own configuration and database setup. Follow the module guide before opening that service:

- [FixMyCity setup](FixMyCity/README.md)
- [Smart Lost & Found setup](smart%20lost%20and%20found/README.md)
- [Smart Queue setup](smart-queue/README.md)
- [Smart Vet setup](smart-vet/README.md)
- Transport schemas and connection settings are in [`transport/config/`](transport/config/).

Smart Lost & Found creates the configured `lost_and_found` database, its base tables, migrations, and default categories on first use when the configured MySQL account has permission to create databases. It does not seed demo accounts or reports. Its stable public URL is `lost-and-found/index.php`; the application source is in `smart lost and found/`.

## Shared sign-in

The site’s main sign-in is handled by FixMyCity. Smart Lost & Found uses that shared PHP session and creates a local profile from the signed-in user’s email the first time they use the service. Visitors can browse reports without signing in; actions that create or manage reports require an account.

Other modules may have their own authentication flows. Their account and role behavior is described in each module’s guide.

## Repository layout

```text
.
├── assets/                 # Shared portal styles and scripts
├── backoffice/             # Shared admin entry pages
├── FixMyCity/              # Community issue reporting
├── frontoffice/            # Shared service entry pages
├── lost-and-found/         # Stable Smart Lost & Found entry point
├── mybledi/                # MyBledi account module
├── smart lost and found/   # Smart Lost & Found application
├── smart-queue/            # Queue tickets and service management
├── smart-sport/            # Sports service logic and assets
├── smart-vet/              # Pet and appointment services
├── transport/              # Transport and vehicle services
├── index.php               # Redirects to FixMyCity sign-in
└── services.php            # MyBledi service directory
```

## Configuration and data

Database settings are module-specific. Smart Lost & Found accepts `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, and `DB_PASS` environment variables; its defaults are intended for local XAMPP. Other modules keep their settings in their own `config/` folders.

Do not import a module’s baseline schema over a database that already contains data. Use its migration instructions for updates, and keep real credentials out of source control.

## Notes

- Smart Lost & Found matching is explainable rule-based scoring, not machine learning.
- The modules are separate applications connected by the portal and shared navigation; they do not all use one database.
- For module-specific routes, features, and database instructions, see that module’s README.
