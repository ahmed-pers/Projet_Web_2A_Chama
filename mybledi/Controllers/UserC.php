<?php
// CONTRÔLEUR CRUD : toutes les requêtes PDO sont ici (requêtes préparées).
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../Models/User.php';

class UserC
{
    // CREATE
    public function addUser(User $user)
    {
        $sql = "INSERT INTO users (nom, email, password, role)
                VALUES (:nom, :email, :password, :role)";
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            return $query->execute([
                'nom'      => $user->getNom(),
                'email'    => $user->getEmail(),
                'password' => password_hash($user->getPassword(), PASSWORD_DEFAULT),
                'role'     => 'user', // l'inscription crée toujours un utilisateur normal
            ]);
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return false;
        }
    }

    // READ (un utilisateur)
    public function findByEmail($email)
    {
        $db = config::getConnexion();
        try {
            $query = $db->prepare('SELECT * FROM users WHERE email = :email LIMIT 1');
            $query->execute(['email' => $email]);
            return $query->fetch() ?: null;
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return null;
        }
    }

    public function getUser($id)
    {
        $db = config::getConnexion();
        try {
            $query = $db->prepare('SELECT * FROM users WHERE id = :id');
            $query->execute(['id' => $id]);
            return $query->fetch() ?: null;
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return null;
        }
    }

    // READ (liste, pour l'admin)
    public function listUsers()
    {
        $db = config::getConnexion();
        try {
            return $db->query('SELECT id, nom, email, role, created_at FROM users ORDER BY id')->fetchAll();
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return [];
        }
    }

    // LOGIN : retourne le tableau de l'utilisateur ou null
    public function login($email, $password)
    {
        $user = $this->findByEmail($email);
        if ($user && password_verify($password, $user['password'])) {
            return $user;
        }
        return null;
    }

    // UPDATE (rôle)
    public function updateRole($id, $role)
    {
        if (!in_array($role, ['admin', 'user'], true)) {
            return 0;
        }
        $db = config::getConnexion();
        try {
            $query = $db->prepare('UPDATE users SET role = :role WHERE id = :id');
            $query->execute(['role' => $role, 'id' => $id]);
            return $query->rowCount();
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return 0;
        }
    }

    // DELETE
    public function deleteUser($id)
    {
        $db = config::getConnexion();
        try {
            $query = $db->prepare('DELETE FROM users WHERE id = :id');
            $query->execute(['id' => $id]);
            return $query->rowCount();
        } catch (PDOException $e) {
            error_log($e->getMessage());
            return 0;
        }
    }
}
