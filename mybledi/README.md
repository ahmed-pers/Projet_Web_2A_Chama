# mybledi – PHP login (PDO + MVC, admin / user)

## Structure
```
mybledi/
├── config.php              connexion PDO (Singleton, ERRMODE_EXCEPTION, FETCH_ASSOC)
├── database.sql            table users + 2 comptes de démo
├── index.php               redirige vers Views/login.php
├── Models/User.php         entité User
├── Controllers/
│   ├── UserC.php           CRUD PDO (addUser, findByEmail, listUsers, updateRole, deleteUser, login)
│   └── Auth.php            session, rôles, CSRF, messages flash
├── Views/
│   ├── login.php  register.php  logout.php
│   ├── dashboard.php       espace utilisateur normal
│   ├── admin.php           espace admin (liste, changer le rôle, supprimer)
│   └── partials/           logo + bouton thème
└── assets/css/style.css  assets/js/app.js
```

## Installation (XAMPP / WAMP)
1. Copy the `mybledi` folder into `htdocs` (XAMPP) or `www` (WAMP).
2. Start Apache + MySQL, open phpMyAdmin, and import `database.sql`.
3. Check the credentials in `config.php` (default: root, empty password, database `mybledi`).
4. Open http://localhost/mybledi/

## Demo accounts
| Role  | Email             | Password  |
|-------|-------------------|-----------|
| Admin | admin@mybledi.tn  | Admin@123 |
| User  | user@mybledi.tn   | User@1234 |

Change these passwords before any real use.

## Rules
- Sign-up always creates a normal user. Only an admin can promote someone to admin.
- Passwords are stored with `password_hash` (bcrypt) and checked with `password_verify`.
- All SQL uses prepared statements. Forms have a CSRF token. Output is escaped.
- `admin.php` is for admins only; `dashboard.php` is for users only.
