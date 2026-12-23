<?php

class Uploader
{
    private const ALLOWED = [
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'webp' => 'image/webp',
        'gif' => 'image/gif',
    ];
    private const MAX_BYTES = 3 * 1024 * 1024;

    public static function handle(string $fieldName, string $subfolder, ?string $existing, ?string &$error = null): ?string
    {
        if (!isset($_FILES[$fieldName]) || $_FILES[$fieldName]['error'] === UPLOAD_ERR_NO_FILE) {
            return $existing;
        }

        $file = $_FILES[$fieldName];

        if ($file['error'] !== UPLOAD_ERR_OK) {
            $error = 'err_upload';
            return $existing;
        }

        if ($file['size'] > self::MAX_BYTES) {
            $error = 'err_upload_size';
            return $existing;
        }

        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $mime = function_exists('mime_content_type') ? mime_content_type($file['tmp_name']) : self::ALLOWED[$ext] ?? '';

        if (!isset(self::ALLOWED[$ext]) || $mime !== self::ALLOWED[$ext]) {
            $error = 'err_upload_type';
            return $existing;
        }

        $root = dirname(__DIR__);
        $dir = $root . '/uploads/' . $subfolder;
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $filename = bin2hex(random_bytes(8)) . '.' . $ext;

        if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $filename)) {
            $error = 'err_upload_save';
            return $existing;
        }

        self::delete($existing);

        return 'uploads/' . $subfolder . '/' . $filename;
    }

    public static function delete(?string $relativePath): void
    {
        if (!$relativePath || !str_starts_with($relativePath, 'uploads/')) {
            return;
        }
        $path = dirname(__DIR__) . '/' . $relativePath;
        if (is_file($path)) {
            @unlink($path);
        }
    }
}
