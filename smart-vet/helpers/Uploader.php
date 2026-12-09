<?php

/**
 * Handles one uploaded photo (for a pet or a veterinarian).
 * Keeps the messy $_FILES / move_uploaded_file logic out of the controllers.
 */
class Uploader
{
    private const ALLOWED = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'gif' => 'image/gif'];
    private const MAX_BYTES = 3 * 1024 * 1024; // 3 MB

    /**
     * @param string      $fieldName e.g. "photo" (the <input type="file" name="photo"> field)
     * @param string      $subfolder "animals" or "vets" (inside /uploads)
     * @param string|null $existing  the photo path already in the database (kept if no new file is sent)
     * @return string|null the relative path to store in the database ("uploads/animals/xxx.jpg"), or null
     */
    public static function handle(string $fieldName, string $subfolder, ?string $existing, ?string &$error = null): ?string
    {
        if (!isset($_FILES[$fieldName]) || $_FILES[$fieldName]['error'] === UPLOAD_ERR_NO_FILE) {
            // no new file chosen: keep whatever was already there
            return $existing;
        }

        $file = $_FILES[$fieldName];

        if ($file['error'] !== UPLOAD_ERR_OK) {
            $error = 'The photo could not be uploaded (upload error ' . $file['error'] . ').';
            return $existing;
        }

        if ($file['size'] > self::MAX_BYTES) {
            $error = 'The photo is too big (max 3 MB).';
            return $existing;
        }

        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!isset(self::ALLOWED[$ext])) {
            $error = 'Please upload a photo in JPG, PNG, WEBP or GIF format.';
            return $existing;
        }

        $root = dirname(__DIR__); // project root (…/MyBledi)
        $dir = $root . '/uploads/' . $subfolder;
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $filename = bin2hex(random_bytes(8)) . '.' . $ext;
        $destination = $dir . '/' . $filename;

        if (!move_uploaded_file($file['tmp_name'], $destination)) {
            $error = 'The photo could not be saved on the server.';
            return $existing;
        }

        // delete the old photo, if this is a replacement
        // (only files we uploaded ourselves - never the bundled assets)
        if ($existing && str_starts_with($existing, 'uploads/')) {
            $oldPath = $root . '/' . $existing;
            if (is_file($oldPath)) {
                @unlink($oldPath);
            }
        }

        return 'uploads/' . $subfolder . '/' . $filename;
    }

    /** removes a photo file from disk (used when a record is deleted) */
    public static function delete(?string $relativePath): void
    {
        if (!$relativePath) {
            return;
        }
        $path = dirname(__DIR__) . '/' . $relativePath;
        if (is_file($path)) {
            @unlink($path);
        }
    }
}
