<?php
declare(strict_types=1);

/* Validated image uploads and galleries for items. */

const MAX_ITEM_IMAGES = 4;
const MAX_ITEM_IMAGE_BYTES = 3145728; // 3 MiB
const ITEM_IMAGE_MIMES = [
    'image/jpeg' => 'jpg',
    'image/png' => 'png',
    'image/gif' => 'gif',
    'image/webp' => 'webp',
];

function uploads_dir(): string
{
    return dirname(__DIR__) . '/uploads';
}

function image_url(string $fileName): string
{
    return 'uploads/' . rawurlencode($fileName);
}

function images_for_item(int $itemId): array
{
    $stmt = db()->prepare('SELECT image_id, file_name, sort_order, created_at
        FROM ITEM_IMAGES WHERE item_id = :id ORDER BY sort_order ASC, image_id ASC');
    $stmt->execute(['id' => $itemId]);
    return $stmt->fetchAll();
}

function count_item_images(int $itemId): int
{
    $stmt = db()->prepare('SELECT COUNT(*) FROM ITEM_IMAGES WHERE item_id = :id');
    $stmt->execute(['id' => $itemId]);
    return (int) $stmt->fetchColumn();
}

/**
 * Persist validated uploads for an existing item.
 * Returns an array of translation keys describing any problems.
 */
function save_item_images(int $itemId, array $uploads, ?int $existingCount = null): array
{
    $errors = [];
    if (!is_array($uploads['name'] ?? null)) return $errors;

    $existing = $existingCount ?? count_item_images($itemId);
    $slots = MAX_ITEM_IMAGES - $existing;
    $names = $uploads['name'];
    $total = count($names);
    if ($total > $slots) {
        $errors[] = 'too_many_images';
        $total = max(0, $slots);
    }

    $dir = uploads_dir();
    if (!is_dir($dir)) @mkdir($dir, 0750, true);
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $moved = [];

    for ($i = 0; $i < $total; $i++) {
        $errCode = (int) ($uploads['error'][$i] ?? UPLOAD_ERR_NO_FILE);
        if ($errCode === UPLOAD_ERR_NO_FILE) continue;
        if ($errCode !== UPLOAD_ERR_OK) {
            $errors[] = 'image_upload_error';
            continue;
        }

        $tmp = (string) ($uploads['tmp_name'][$i] ?? '');
        $size = (int) ($uploads['size'][$i] ?? 0);
        if ($tmp === '' || !is_uploaded_file($tmp)) {
            $errors[] = 'image_upload_error';
            continue;
        }
        if ($size <= 0 || $size > MAX_ITEM_IMAGE_BYTES) {
            $errors[] = 'image_too_large';
            continue;
        }

        $info = @getimagesize($tmp);
        if ($info === false || !isset(ITEM_IMAGE_MIMES[$info['mime'] ?? ''])) {
            $errors[] = 'image_invalid';
            continue;
        }
        $detected = (string) $finfo->file($tmp);
        if (!isset(ITEM_IMAGE_MIMES[$detected]) || $detected !== $info['mime']) {
            $errors[] = 'image_invalid';
            continue;
        }

        $ext = ITEM_IMAGE_MIMES[$detected];
        $fileName = bin2hex(random_bytes(16)) . '.' . $ext;
        $target = $dir . '/' . $fileName;
        if (!move_uploaded_file($tmp, $target)) {
            $errors[] = 'image_upload_error';
            continue;
        }
        $moved[] = $target;

        $stmt = db()->prepare('INSERT INTO ITEM_IMAGES (item_id, file_name, sort_order)
            VALUES (:item_id, :file_name, :sort_order)');
        try {
            $stmt->execute(['item_id' => $itemId, 'file_name' => $fileName, 'sort_order' => $existing]);
        } catch (PDOException $e) {
            $errors[] = 'image_upload_error';
            continue;
        }
        $existing++;
    }

    return array_values(array_unique($errors));
}

function delete_item_image(int $imageId, int $itemId): bool
{
    $stmt = db()->prepare('SELECT file_name FROM ITEM_IMAGES WHERE image_id = :id AND item_id = :item_id');
    $stmt->execute(['id' => $imageId, 'item_id' => $itemId]);
    $fileName = $stmt->fetchColumn();
    if (!is_string($fileName) || $fileName === '') return false;

    db()->prepare('DELETE FROM ITEM_IMAGES WHERE image_id = :id')->execute(['id' => $imageId]);
    unlink_if_unreferenced($fileName);
    return true;
}

function delete_images_for_item(int $itemId): void
{
    $stmt = db()->prepare('SELECT file_name FROM ITEM_IMAGES WHERE item_id = :id');
    $stmt->execute(['id' => $itemId]);
    $files = $stmt->fetchAll(PDO::FETCH_COLUMN);
    db()->prepare('DELETE FROM ITEM_IMAGES WHERE item_id = :id')->execute(['id' => $itemId]);
    foreach ($files as $file) unlink_if_unreferenced((string) $file);
}

function delete_images_for_user(int $userId): void
{
    $stmt = db()->prepare('SELECT item_id FROM ITEMS WHERE user_id = :id');
    $stmt->execute(['id' => $userId]);
    foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $itemId) {
        delete_images_for_item((int) $itemId);
    }
}

function unlink_if_unreferenced(string $fileName): void
{
    if (!preg_match('/^[a-f0-9]{32}\.(jpg|png|gif|webp)$/', $fileName)) return;
    $stmt = db()->prepare('SELECT COUNT(*) FROM ITEM_IMAGES WHERE file_name = :f');
    $stmt->execute(['f' => $fileName]);
    if ((int) $stmt->fetchColumn() > 0) return;
    $path = uploads_dir() . '/' . $fileName;
    if (is_file($path)) @unlink($path);
}
