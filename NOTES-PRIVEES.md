# Notes privées — Smart Queue

> Fichier local uniquement. Il est ignoré par Git : ne pas le publier.

## Comptes de démonstration

| Rôle | Email | Mot de passe |
|---|---|---|
| Administrateur | `admin@smartqueue.local` | `admin123` |
| Client | `demo@smartqueue.local` | `demo1234` |

Les mots de passe sont stockés hachés dans la table `users` (`password_hash`).

## URLs

- Application : http://localhost/smart-queue-app/
- Fallback PHP : http://127.0.0.1:8099/
- Admin : http://localhost/smart-queue-app/index.php?url=admin/login
- Espace client : http://localhost/smart-queue-app/index.php?url=user/login
- phpMyAdmin : http://localhost/phpmyadmin/ (base `smart_queue`)

## Dépôt GitHub

- https://github.com/ahmed-pers/Projet_Web_2A_Chama/tree/smart-queue
- L'application est dans le dossier `smart-queue/` de la branche `smart-queue`.
