<?php
declare(strict_types=1);

/*
 * Modular, optional image-based similarity (no paid APIs, no external services).
 * Uses a local 64-bit difference hash (dHash) when the PHP GD extension exists.
 * When GD is missing — as on this server — it reports "unavailable" and produces
 * NO scores, so the platform never pretends to perform visual matching.
 */

function image_matching_status(): array
{
    if (!extension_loaded('gd')) {
        return [
            'available' => false,
            'engine' => 'none',
            'reason' => 'gd_missing',
        ];
    }
    if (!function_exists('imagecreatefromjpeg') || !function_exists('imagecreatetruecolor')) {
        return [
            'available' => false,
            'engine' => 'none',
            'reason' => 'gd_incomplete',
        ];
    }
    return [
        'available' => true,
        'engine' => 'local_dhash',
        'reason' => '',
    ];
}

/** 64-bit difference hash; returns null if the file cannot be decoded. */
function image_dhash(string $filePath): ?string
{
    if (!is_file($filePath)) return null;
    $info = @getimagesize($filePath);
    if ($info === false) return null;
    $mime = $info['mime'] ?? '';
    $img = match ($mime) {
        'image/jpeg' => @imagecreatefromjpeg($filePath),
        'image/png' => @imagecreatefrompng($filePath),
        'image/gif' => @imagecreatefromgif($filePath),
        'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($filePath) : false,
        default => false,
    };
    if (!$img) return null;

    $w = (int) ($info[0] ?? 0);
    $h = (int) ($info[1] ?? 0);
    if ($w < 9 || $h < 8) { imagedestroy($img); return null; }

    $small = imagecreatetruecolor(9, 8);
    imagecopyresampled($small, $img, 0, 0, 0, 0, 9, 8, $w, $h);
    imagedestroy($img);

    $bits = '';
    for ($y = 0; $y < 8; $y++) {
        for ($x = 0; $x < 8; $x++) {
            $left = imagecolorat($small, $x, $y);
            $right = imagecolorat($small, $x + 1, $y);
            $lumL = (($left >> 16) & 255) * 0.299 + (($left >> 8) & 255) * 0.587 + ($left & 255) * 0.114;
            $lumR = (($right >> 16) & 255) * 0.299 + (($right >> 8) & 255) * 0.587 + ($right & 255) * 0.114;
            $bits .= $lumL > $lumR ? '1' : '0';
        }
    }
    imagedestroy($small);
    return $bits;
}

/** Similarity percentage (0–100) from two dHash strings, or null when unavailable. */
function image_similarity_percent(?string $hashA, ?string $hashB): ?float
{
    if ($hashA === null || $hashB === null || strlen($hashA) !== 64 || strlen($hashB) !== 64) {
        return null;
    }
    $different = 0;
    for ($i = 0; $i < 64; $i++) {
        if ($hashA[$i] !== $hashB[$i]) $different++;
    }
    return round((64 - $different) * 100 / 64, 1);
}

/**
 * Optional visual similarity suggestions between one item's photos and other items.
 * Returns [] without scoring whenever the image engine is unavailable.
 */
function find_image_similarities(int $itemId, float $minPercent = 80.0): array
{
    $status = image_matching_status();
    if (!$status['available']) return [];

    $sourceFiles = images_for_item($itemId);
    if (!$sourceFiles) return [];
    $sourceHashes = [];
    foreach ($sourceFiles as $img) {
        $hash = image_dhash(uploads_dir() . '/' . $img['file_name']);
        if ($hash !== null) $sourceHashes[] = $hash;
    }
    if (!$sourceHashes) return [];

    $stmt = db()->prepare('SELECT item_id, file_name FROM ITEM_IMAGES WHERE item_id <> :id');
    $stmt->execute(['id' => $itemId]);
    $best = [];
    foreach ($stmt->fetchAll() as $row) {
        $hash = image_dhash(uploads_dir() . '/' . $row['file_name']);
        if ($hash === null) continue;
        $score = 0.0;
        foreach ($sourceHashes as $source) {
            $score = max($score, (float) image_similarity_percent($source, $hash));
        }
        $otherId = (int) $row['item_id'];
        if ($score >= $minPercent && ($best[$otherId] ?? 0) < $score) {
            $best[$otherId] = $score;
        }
    }
    arsort($best);
    return $best;
}
