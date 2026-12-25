<?php
declare(strict_types=1);

/* Item conversations and validated photo attachments. */

function get_messages_for_item(int $itemId): array
{
    $stmt = db()->prepare('SELECT m.*, u.full_name, u.email FROM MESSAGES m
        JOIN USERS u ON u.user_id = m.sender_id WHERE m.item_id = :id ORDER BY m.message_id ASC');
    $stmt->execute(['id' => $itemId]);
    return $stmt->fetchAll();
}

function create_message(int $itemId, int $senderId, string $content, ?string $imageName = null): int
{
    $stmt = db()->prepare('INSERT INTO MESSAGES (item_id, sender_id, content, image_name)
        VALUES (:item_id, :sender_id, :content, :image_name)');
    $stmt->execute([
        'item_id' => $itemId,
        'sender_id' => $senderId,
        'content' => $content,
        'image_name' => $imageName,
    ]);
    return (int) db()->lastInsertId();
}

/**
 * Validate and store one optional chat photo.
 * Returns [fileName|null, errorKey|''] — content may be empty when a valid photo is attached.
 */
function save_message_image(array $upload): array
{
    $errCode = (int) ($upload['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($errCode === UPLOAD_ERR_NO_FILE) return [null, ''];
    if ($errCode !== UPLOAD_ERR_OK) return [null, 'image_upload_error'];

    $tmp = (string) ($upload['tmp_name'] ?? '');
    $size = (int) ($upload['size'] ?? 0);
    if ($tmp === '' || !is_uploaded_file($tmp)) return [null, 'image_upload_error'];
    if ($size <= 0 || $size > MAX_ITEM_IMAGE_BYTES) return [null, 'image_too_large'];

    $info = @getimagesize($tmp);
    if ($info === false || !isset(ITEM_IMAGE_MIMES[$info['mime'] ?? ''])) return [null, 'image_invalid'];
    $detected = (new finfo(FILEINFO_MIME_TYPE))->file($tmp);
    if (!isset(ITEM_IMAGE_MIMES[$detected]) || $detected !== $info['mime']) return [null, 'image_invalid'];

    $dir = uploads_dir();
    if (!is_dir($dir)) @mkdir($dir, 0750, true);
    $fileName = bin2hex(random_bytes(16)) . '.' . ITEM_IMAGE_MIMES[$detected];
    $target = $dir . '/' . $fileName;
    if (!move_uploaded_file($tmp, $target)) return [null, 'image_upload_error'];
    return [$fileName, ''];
}

function delete_message_image(?string $fileName): void
{
    if (!is_string($fileName) || !preg_match('/^[a-f0-9]{32}\.(jpg|png|gif|webp)$/', $fileName)) return;
    $stmt = db()->prepare('SELECT COUNT(*) FROM MESSAGES WHERE image_name = :f');
    $stmt->execute(['f' => $fileName]);
    if ((int) $stmt->fetchColumn() > 0) return;
    $path = uploads_dir() . '/' . $fileName;
    if (is_file($path)) @unlink($path);
}

function all_messages(): array
{
    return db()->query('SELECT m.message_id, m.content, m.image_name, m.created_at, m.item_id,
        i.title AS item_title, u.full_name AS sender_name, u.email AS sender_email
        FROM MESSAGES m JOIN USERS u ON u.user_id = m.sender_id
        JOIN ITEMS i ON i.item_id = m.item_id ORDER BY m.message_id DESC')->fetchAll();
}

function delete_message_by_id(int $id): void
{
    $stmt = db()->prepare('SELECT image_name FROM MESSAGES WHERE message_id = :id');
    $stmt->execute(['id' => $id]);
    $image = $stmt->fetchColumn();
    db()->prepare('DELETE FROM MESSAGES WHERE message_id = :id')->execute(['id' => $id]);
    delete_message_image(is_string($image) ? $image : null);
}
