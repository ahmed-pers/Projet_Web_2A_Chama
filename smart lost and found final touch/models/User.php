<?php
declare(strict_types=1);

function find_user_by_email(string $email): ?array
{
    $stmt = db()->prepare('SELECT * FROM USERS WHERE email = :email LIMIT 1');
    $stmt->execute(['email' => trim(mb_strtolower($email))]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function find_user_by_id(int $id): ?array
{
    $stmt = db()->prepare('SELECT * FROM USERS WHERE user_id = :id LIMIT 1');
    $stmt->execute(['id' => $id]);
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
    $avatarStmt = db()->prepare('SELECT avatar FROM USERS WHERE user_id = :id');
    $avatarStmt->execute(['id' => $id]);
    $oldAvatar = $avatarStmt->fetchColumn();
    db()->prepare('DELETE FROM USERS WHERE user_id = :id')->execute(['id' => $id]);
    if (is_string($oldAvatar) && $oldAvatar !== '') delete_orphan_avatar($oldAvatar);
}

function set_user_role(int $id, string $role): void
{
    db()->prepare('UPDATE USERS SET role = :role WHERE user_id = :id')->execute(['role' => $role, 'id' => $id]);
}

/** Replace a user's avatar with a validated upload; removes the previous orphan file. */
function update_user_avatar(int $userId, array $upload): array
{
    [$fileName, $err] = save_message_image($upload);
    if ($err !== '') return ['ok' => false, 'error' => $err];
    if ($fileName === null) return ['ok' => false, 'error' => 'image_invalid'];

    $oldStmt = db()->prepare('SELECT avatar FROM USERS WHERE user_id = :id');
    $oldStmt->execute(['id' => $userId]);
    $old = $oldStmt->fetchColumn();

    $stmt = db()->prepare('UPDATE USERS SET avatar = :avatar WHERE user_id = :id');
    $stmt->execute(['avatar' => $fileName, 'id' => $userId]);
    if (is_string($old) && $old !== '' && $old !== $fileName) {
        delete_orphan_avatar($old);
    }
    return ['ok' => true, 'avatar' => $fileName];
}

function remove_user_avatar(int $userId): void
{
    $stmt = db()->prepare('SELECT avatar FROM USERS WHERE user_id = :id');
    $stmt->execute(['id' => $userId]);
    $old = $stmt->fetchColumn();
    db()->prepare('UPDATE USERS SET avatar = NULL WHERE user_id = :id')->execute(['id' => $userId]);
    if (is_string($old) && $old !== '') delete_orphan_avatar($old);
}

function delete_orphan_avatar(string $fileName): void
{
    if (!preg_match('/^[a-f0-9]{32}\.(jpg|png|gif|webp)$/', $fileName)) return;
    foreach (['USERS' => 'avatar', 'MESSAGES' => 'image_name', 'ITEM_IMAGES' => 'file_name'] as $table => $col) {
        $stmt = db()->prepare("SELECT 1 FROM {$table} WHERE {$col} = :f LIMIT 1");
        $stmt->execute(['f' => $fileName]);
        if ($stmt->fetchColumn() !== false) return;
    }
    $path = uploads_dir() . '/' . $fileName;
    if (is_file($path)) @unlink($path);
}

/** Create a one-time local verification token (no SMTP server is assumed). */
function create_verification_token(int $userId): string
{
    $token = bin2hex(random_bytes(24));
    db()->prepare('UPDATE USERS SET verification_token = :t, email_verified = 0, verified_at = NULL WHERE user_id = :id')
        ->execute(['t' => $token, 'id' => $userId]);
    return $token;
}

function verify_email_token(string $token): ?array
{
    if (!preg_match('/^[a-f0-9]{48}$/', $token)) return null;
    $stmt = db()->prepare('SELECT * FROM USERS WHERE verification_token = :t LIMIT 1');
    $stmt->execute(['t' => $token]);
    $user = $stmt->fetch();
    if (!$user) return null;
    db()->prepare('UPDATE USERS SET email_verified = 1, verified_at = CURRENT_TIMESTAMP, verification_token = NULL WHERE user_id = :id')
        ->execute(['id' => (int) $user['user_id']]);
    return $user;
}
