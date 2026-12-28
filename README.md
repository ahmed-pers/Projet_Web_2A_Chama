# SportRandomPlayers — Dossier Final (Front Office Horizontal & Logo Smart Sport)

## Contenu de l'archive finale
- **Front Office (navigation horizontale uniquement)** :
  - `views/layouts/front_layout.php` : mise en page horizontale sans barre latérale gauche.
  - `views/partials/front_navbar.php` : logo **Smart Sport** (`public/img/logo-smart-sport.png`) en haut à gauche et liens horizontaux (`Accueil`, `Matchs`, `Stades`, `Participations`, `Back Office`, `Inscription`).
  - `views/front/dashboard.php` : bannière d'accueil, indicateurs clés, parcours en 3 étapes et cartes des prochains matchs.
  - `views/front/matchs/*`, `views/front/stades/*`, `views/front/participations/*` : consultation des matchs, Smart Stadium Locator (Tunisie), inscription et suivi de participation.
- **Back Office & Cœur applicatif préservés** :
  - `views/layouts/back_layout.php`, `views/partials/back_sidebar.php`, `controllers/*`, `models/*`, `core/*`, `config/*`, `database/smartcity.sql`.

## Installation rapide (XAMPP)
1. Extraire le dossier `SportRandomPlayers` dans `C:\xampp\htdocs\`.
2. Démarrer **Apache** et **MySQL** dans XAMPP.
3. Importer `database/smartcity.sql` dans **phpMyAdmin** (base `smartcity_sport`).
4. Ouvrir `http://localhost/SportRandomPlayers/index.php` dans le navigateur.
