<?php
declare(strict_types=1);

function find_user_by_email(string $email): ?array
{
    $stmt = db()->prepare('SELECT * FROM USERS WHERE email = :email LIMIT 1');
    $stmt->execute(['email' => trim(mb_strtolower($email))]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function create_user(string $name, string $email, string $password, string $role = 'user'): void
{
    $stmt = db()->prepare("INSERT INTO USERS (full_name, email, password_hash, role) VALUES (:name,:email,:ph,:role)");
    $stmt->execute(['name' => $name, 'email' => $email, 'ph' => password_hash($password, PASSWORD_DEFAULT), 'role' => $role]);
}

function set_user_password(int $id, string $name, string $password): void
{
    $stmt = db()->prepare('UPDATE USERS SET full_name=:name, password_hash=:ph WHERE user_id=:id');
    $stmt->execute(['name' => $name, 'ph' => password_hash($password, PASSWORD_DEFAULT), 'id' => $id]);
}

function all_users(): array
{
    return db()->query('SELECT user_id, full_name, email, role, created_at FROM USERS ORDER BY user_id DESC')->fetchAll();
}

function delete_user_by_id(int $id): void
{
    $itemIds = db()->prepare('SELECT item_id FROM ITEMS WHERE user_id = :id');
    $itemIds->execute(['id' => $id]);
    foreach ($itemIds->fetchAll() as $r) {
        db()->prepare('DELETE FROM MESSAGES WHERE item_id = :iid')->execute(['iid' => $r['item_id']]);
    }
    db()->prepare('DELETE FROM MESSAGES WHERE sender_id = :id')->execute(['id' => $id]);
    db()->prepare('DELETE FROM ITEMS WHERE user_id = :id')->execute(['id' => $id]);
    db()->prepare('DELETE FROM USERS WHERE user_id = :id')->execute(['id' => $id]);
}

function set_user_role(int $id, string $role): void
{
    db()->prepare('UPDATE USERS SET role = :role WHERE user_id = :id')->execute(['role' => $role, 'id' => $id]);
}
