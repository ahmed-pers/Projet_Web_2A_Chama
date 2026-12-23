# Smart Queue — Gestion de file d'attente

Projet pédagogique **PHP / MySQL** avec **architecture MVC**, **POO** et **PDO**.
Il comprend un **Front Office** (compte client, prise de ticket et suivi) et un
**Back Office** (gestion des services, des tickets et des utilisateurs).

---

## 1. Installation avec XAMPP

1. Copier le dossier `smart-queue` dans `C:\xampp\htdocs\`.
2. Démarrer **Apache** et **MySQL** depuis le panneau XAMPP.
3. Ouvrir [http://localhost/phpmyadmin](http://localhost/phpmyadmin) puis importer
   le fichier `database.sql` (onglet **Importer**).
   Cela crée la base `smart_queue` avec les tables `users`, `services` et `tickets`
   (deux tables liées + les comptes de démonstration).
4. Vérifier la configuration dans `config/config.php` :
   - `DB_HOST` = `localhost`
   - `DB_NAME` = `smart_queue`
   - `DB_USER` = `root`
   - `DB_PASS` = `` (vide par défaut sous XAMPP)
5. Ouvrir : [http://localhost/smart-queue/](http://localhost/smart-queue/)

> Si le dossier est renommé, l'URL de base est détectée automatiquement.

### Comptes

Les comptes sont stockés dans la table `users`. Les mots de passe sont hachés avec
`password_hash()` puis vérifiés avec `password_verify()` (aucun mot de passe en clair).

Les identifiants de démonstration sont fournis **séparément** dans la note locale du
projet (fichier non versionné) et ne sont pas publiés dans ce dépôt.

---

## 2. URLs principales

| Espace | URL | Description |
|---|---|---|
| Front | `/smart-queue/index.php` | Accueil + liste des services |
| Front | `?url=queue/take` | Prendre un ticket |
| Front | `?url=queue/status` | Suivre un ticket avec son code |
| Front | `?url=user/register` | Créer un compte client |
| Front | `?url=user/login` | Connexion client |
| Front | `?url=user/profile` | Mes tickets (historique du compte) |
| Back | `?url=admin/login` | Connexion administrateur |
| Back | `?url=admin/dashboard` | Tableau de bord / statistiques |
| Back | `?url=admin/services` | CRUD des services |
| Back | `?url=admin/tickets` | Gestion des tickets du jour |
| Back | `?url=admin/users` | Liste des comptes utilisateurs |

### Langues

L'interface est disponible en **français** (par défaut), **anglais** et **arabe**.
Le petit sélecteur `FR | EN | AR` se trouve dans l'en-tête du site et dans la barre
latérale du back office. La langue choisie est gardée en session et l'arabe passe
automatiquement la page en écriture de droite à gauche (`dir="rtl"`). On peut aussi
forcer une langue avec `?lang=fr`, `?lang=en` ou `?lang=ar` dans l'URL.

---

## 3. Structure du projet (MVC)

```
smart-queue/
├── index.php                  → Front controller (routage)
├── database.sql               → Base de données + données de démonstration
├── config/
│   └── config.php             → Connexion BDD, constantes, URL de base
├── core/
│   ├── Database.php           → Connexion PDO (Singleton)
│   ├── Model.php              → Modèle de base (CRUD commun)
│   ├── Controller.php         → Contrôleur de base (vues, redirections)
│   ├── Validator.php          → Validation serveur des formulaires
│   └── helpers.php            → Fonctions utilitaires (e, status_label...)
├── models/
│   ├── User.php               → Comptes, inscription et connexion
│   ├── Service.php            → Entité Service + règles métier
│   └── Ticket.php             → Entité Ticket + règles métier
├── controllers/
│   ├── HomeController.php
│   ├── QueueController.php
│   ├── UserController.php
│   ├── AdminLoginController.php
│   ├── AdminDashboardController.php
│   ├── AdminServicesController.php
│   ├── AdminTicketsController.php
│   └── AdminUsersController.php
├── views/
│   ├── layout/                → header + footer
│   ├── home.php, errors/      → Front
│   ├── user/                  → register, login, profile
│   ├── queue/                 → take, success, status
│   └── admin/                 → login, dashboard, services/, tickets/, users/
└── assets/
    ├── css/style.css          → Interface simple et responsive
    └── js/validate.js         → Validation JavaScript des formulaires
```

---

## 4. Les entités liées (jointure)

- **users** : `id`, `name`, `email`, `password` (haché), `phone`, `role`, `created_at`
- **services** : `id`, `name`, `prefix`, `description`, `avg_minutes`, `is_active`
- **tickets** : `id`, `user_id` (clé étrangère optionnelle), `service_id` (clé étrangère),
  `number`, `code`, `client_name`, `phone`, `status`, `ticket_date`, `created_at`,
  `called_at`, `finished_at`

Relations : **un service possède plusieurs tickets** (`1..N`) et **un utilisateur
possède plusieurs tickets** (`1..N`). La jointure service/ticket est utilisée dans
`Ticket::findDetailed()`, `Ticket::findByCode()`, `Ticket::filtered()` et
`Ticket::findByUser()`. Toutes les requêtes SQL utilisent **PDO** (requêtes préparées).

---

## 5. CRUD réalisés

| Entité | Create | Read | Update | Delete |
|---|---|---|---|---|
| Utilisateur | `user/register` | `user/profile` + `admin/users` | connexion / déconnexion | — (compte conservé) |
| Service | `admin/services/create` | liste + dashboard | `admin/services/edit/{id}` | `admin/services/delete/{id}` |
| Ticket | `queue/take` (front) | liste filtrée + suivi client + historique | statut : appeler / servi / absent | `admin/tickets/delete/{id}` (tickets terminés uniquement) |

---

## 6. Validation des formulaires

Double validation :

- **JavaScript** (`assets/js/validate.js`) : champs `required`, longueur `min`/`max`,
  email, téléphone 8 chiffres, confirmation du mot de passe, nombre entier entre 1 et
  120, préfixe de 2 à 4 lettres.
- **PHP** (`core/Validator.php`) : mêmes règles côté serveur (obligatoire, car le JS
  peut être désactivé) + règles métier dans les modèles.

---

## 7. Règles métier

### Règles métier simples (implémentées)

1. Un compte utilisateur a un **email unique**, un mot de passe de 6 caractères
   minimum (haché) et éventuellement un téléphone unique.
2. Seul un compte avec le rôle **admin** peut accéder au back office.
3. Un ticket pris en étant connecté est automatiquement rattaché au compte
   (`tickets.user_id`) et apparaît dans **Mes tickets**.
4. Le nom d'un service est **obligatoire**, entre 3 et 100 caractères et **unique**.
5. Le préfixe est **unique**, composé de **2 à 4 lettres**.
6. La durée moyenne doit être un entier entre **1 et 120 minutes**.
7. On ne peut pas prendre un ticket pour un service **fermé**.
8. Le nom du client est obligatoire (3 à 100 caractères).
9. Le téléphone doit contenir **8 chiffres**.
10. Une seule demande active (en attente ou appelée) par **téléphone et par jour**.
11. Numéro de ticket **séquentiel par service et par jour** (ex : CL-001, CL-002...).
12. **Un seul ticket appelé à la fois** par service.
13. Un ticket ne peut être **servi** que s'il a été **appelé**.
14. Impossible de **supprimer** un service qui possède des tickets (il faut le désactiver).
15. Impossible de **supprimer un ticket actif** (en attente ou appelé) : seul un ticket
    terminé (servi ou absent) peut être supprimé.

### Règles métier avancées (à présenter au coaching)

- **Attente estimée** = nombre de personnes devant × durée moyenne du service.
- **Statistiques du jour** : en attente, appelés, servis, absents, total.
- **Durée moyenne réelle** calculée à partir de `called_at` et `finished_at`.
- **Suivi client** par code de ticket (position + statut en temps réel).
- Idées d'évolution : priorités (personnes âgées, urgences), notifications SMS/email,
  plages horaires, rendez-vous, historique multi-jours, export CSV, rôles (admin/agent).

---

## 8. Correction attendue : Git et GitHub Projects

Le code ne suffit pas : il faut aussi montrer un travail régulier.

```bash
git init
git add .
git commit -m "Initialisation du projet MVC Smart Queue"

# après chaque fonctionnalité :
git add .
git commit -m "CRUD des services (back office)"
git commit -m "Prise de ticket et suivi client (front office)"
git commit -m "Validation JavaScript et PHP des formulaires"
git commit -m "Règles métier : unicité, service actif, statuts"
git commit -m "Système utilisateur : inscription, connexion et mes tickets"
```

Puis :

1. Créer un dépôt GitHub et pousser le projet (`git remote add origin ...`, `git push`).
2. Créer un **Project Board** GitHub avec les colonnes :
   **Backlog / À faire / En cours / En revue / Terminé**.
3. Ajouter les tâches : CRUD services, CRUD tickets, front office, validation,
   règles métier, tests, documentation.
4. Déplacer les cartes au fur et à mesure et faire des **commits réguliers**
   (un commit significatif par fonctionnalité).

---

## 9. Améliorations possibles (bonus)

- Protection **CSRF** sur les formulaires POST.
- Réinitialisation du mot de passe par email.
- Pagination et recherche dans les listes.
- Journal des actions (traçabilité).
- Tests automatisés (PHPUnit).
- Gestion de plusieurs agents/guichets et rôles supplémentaires.
