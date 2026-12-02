<?php
/**
 * Modèle User : comptes clients et administrateurs.
 */
class User extends Model
{
    protected $table = 'users';

    public function findByEmail($email)
    {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
        $stmt->execute([trim($email)]);
        return $stmt->fetch();
    }

    public function findByPhone($phone)
    {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE phone = ? LIMIT 1");
        $stmt->execute([trim($phone)]);
        return $stmt->fetch();
    }

    public function findSafe($id)
    {
        $stmt = $this->db->prepare(
            "SELECT id, name, email, phone, role, created_at FROM users WHERE id = ? LIMIT 1"
        );
        $stmt->execute([(int) $id]);
        return $stmt->fetch();
    }

    public function create($data)
    {
        $errors = [];

        if ($this->findByEmail($data['email'])) {
            $errors[] = "Un compte existe déjà avec cet email.";
        }

        if ($data['phone'] !== '' && $this->findByPhone($data['phone'])) {
            $errors[] = "Ce numéro de téléphone est déjà utilisé.";
        }

        if ($errors) {
            return ['success' => false, 'errors' => $errors];
        }

        $stmt = $this->db->prepare(
            "INSERT INTO users (name, email, password, phone, role)
             VALUES (?, ?, ?, ?, 'user')"
        );

        $stmt->execute([
            $data['name'],
            strtolower($data['email']),
            password_hash($data['password'], PASSWORD_DEFAULT),
            $data['phone'] !== '' ? $data['phone'] : null,
        ]);

        return ['success' => true, 'id' => (int) $this->db->lastInsertId()];
    }

    public function attemptLogin($email, $password)
    {
        $user = $this->findByEmail(strtolower(trim($email)));

        // On vérifie toujours un hash pour limiter les attaques par timing.
        $hash = $user ? $user['password'] : '$2y$10$VKz.GbBPO5x5Dkzm2FhmCOLSae8VOm1Vu/8sAMpWUnJlSIIcjvImC';

        if (!$user || !password_verify($password, $hash)) {
            return null;
        }

        if (password_needs_rehash($user['password'], PASSWORD_DEFAULT)) {
            $this->updatePassword($user['id'], $password);
        }

        return $this->safeUser($user);
    }

    public function updatePassword($id, $password)
    {
        $stmt = $this->db->prepare("UPDATE users SET password = ? WHERE id = ?");
        return $stmt->execute([password_hash($password, PASSWORD_DEFAULT), (int) $id]);
    }

    public function safeUser($user)
    {
        return [
            'id'    => (int) $user['id'],
            'name'  => $user['name'],
            'email' => $user['email'],
            'phone' => $user['phone'],
            'role'  => $user['role'],
        ];
    }
}
