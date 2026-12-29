# Projet Web 2A - MyBledi

Group project: a portal of city services. `index.php` opens the FixMyCity sign-in and
`services.php` lists every service.

## Modules

| Module | Folder | Entry point |
| --- | --- | --- |
| FixMyCity (problem reporting) | `FixMyCity/` | `FixMyCity/index.php` |
| Smart Lost & Found | `smart lost and found/` (served through `lost-and-found/index.php`) | `lost-and-found/index.php` |
| Smart Queue | `smart-queue/` | `smart-queue/index.php` |
| Transport | `transport/` | `frontoffice/transport.php` |
| Smart Vet | `smart-vet/` | `smart-vet/frontoffice/smart-vet.php` |
| MyBledi login | `mybledi/` | `mybledi/index.php` |
| Smart Sport | `frontoffice/smart-sport.html`, `backoffice/smart-sport.html` | `frontoffice/smart-sport.html` |

`frontoffice/` and `backoffice/` hold the shared service pages, and `assets/` the shared portal styles.

## Setup

Copy the repository into `C:\xampp\htdocs\`, start Apache and MySQL in XAMPP, import each
module's SQL file as described in its own README, then open `http://localhost/Projet_Web_2A_Chama/services.php`.
