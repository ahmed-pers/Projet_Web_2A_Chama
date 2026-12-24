<?php
declare(strict_types=1);

/*
 * Multilingual (EN/FR/AR) normalization and indexed search helpers.
 * Folds case, accents/diacritics, Arabic letter variants and repeated whitespace
 * so "Blue  Nike", "blue nike" and "BLUE   NIKE" produce the same search key.
 */

function search_normalize(string $value): string
{
    $value = mb_strtolower(trim($value), 'UTF-8');
    $value = preg_replace('/\p{Mn}+/u', '', $value) ?? $value; // Latin accents + Arabic harakat
    $fold = [
        'أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ٱ' => 'ا',
        'ى' => 'ي', 'ة' => 'ه', 'ؤ' => 'و', 'ئ' => 'ي',
        'ـ' => '',
    ];
    $value = strtr($value, $fold);
    $value = preg_replace('/[^\p{L}\p{N}]+/u', ' ', $value) ?? '';
    return trim(preg_replace('/\s+/u', ' ', $value) ?? '');
}

function search_tokens(string $value): array
{
    $norm = search_normalize($value);
    if ($norm === '') return [];
    return array_values(array_unique(array_filter(
        explode(' ', $norm),
        static fn($t) => mb_strlen($t, 'UTF-8') >= 2
    )));
}

function search_phrase(string $value): string
{
    return implode(' ', search_tokens($value));
}

/** Store normalized search columns for one item (call after create/edit). */
function update_search_norm(int $itemId): void
{
    $stmt = db()->prepare('SELECT i.*, c.name AS category_name FROM ITEMS i
        JOIN CATEGORIES c ON c.category_id = i.category_id WHERE i.item_id = :id');
    $stmt->execute(['id' => $itemId]);
    $item = $stmt->fetch();
    if (!$item) return;

    $title = search_normalize((string) $item['title']);
    $desc = search_normalize((string) ($item['description'] ?? '') . ' ' . (string) ($item['marks'] ?? ''));
    $combined = implode(' ', array_filter([
        $title,
        $desc,
        search_normalize((string) $item['location']),
        search_normalize((string) ($item['brand'] ?? '')),
        search_normalize((string) ($item['color'] ?? '')),
        search_normalize((string) $item['category_name']),
    ], static fn($s) => $s !== ''));

    db()->prepare('UPDATE ITEMS SET title_norm = :t, desc_norm = :d, search_norm = :s WHERE item_id = :id')
        ->execute(['t' => $title, 'd' => $desc, 's' => $combined, 'id' => $itemId]);
}

/** Idempotent backfill for existing rows after migration 006. */
function backfill_search_norm(): int
{
    $ids = db()->query('SELECT item_id FROM ITEMS')->fetchAll(PDO::FETCH_COLUMN);
    foreach ($ids as $id) update_search_norm((int) $id);
    return count($ids);
}

/**
 * Simple local gazetteer for demo/common campus locations (no paid geocoding API).
 * Items with unrecognized locations keep NULL coordinates and appear in the map fallback list.
 */
function location_gazetteer(): array
{
    return [
        'library' => [36.8065, 10.1815],
        'bibliotheque' => [36.8065, 10.1815],
        'bibliothèque' => [36.8065, 10.1815],
        'مكتبة' => [36.8065, 10.1815],
        'main hall' => [36.8072, 10.1821],
        'entrance' => [36.8070, 10.1825],
        'entree' => [36.8070, 10.1825],
        'cafeteria' => [36.8059, 10.1804],
        'cantine' => [36.8059, 10.1804],
        'مطعم' => [36.8059, 10.1804],
        'campus' => [36.8068, 10.1812],
        'dormitory' => [36.8050, 10.1830],
        'sport' => [36.8046, 10.1798],
        'stadium' => [36.8046, 10.1798],
        'tunis' => [36.8065, 10.1815],
        'sousse' => [35.8256, 10.6369],
        'sfax' => [34.7406, 10.7603],
    ];
}

function guess_coordinates(string $location): ?array
{
    $norm = search_normalize($location);
    $gazetteer = location_gazetteer();
    foreach ($gazetteer as $key => $coords) {
        if ($norm === search_normalize($key) || str_contains($norm, search_normalize($key))) {
            return $coords;
        }
    }
    return null;
}

/** Fill missing coordinates from the local gazetteer only (never overwrites explicit values). */
function backfill_item_coordinates(): int
{
    $rows = db()->query('SELECT item_id, location FROM ITEMS WHERE latitude IS NULL OR longitude IS NULL')
        ->fetchAll();
    $updated = 0;
    $stmt = db()->prepare('UPDATE ITEMS SET latitude = :lat, longitude = :lng WHERE item_id = :id');
    foreach ($rows as $row) {
        $coords = guess_coordinates((string) $row['location']);
        if (!$coords) continue;
        $stmt->execute(['lat' => $coords[0], 'lng' => $coords[1], 'id' => (int) $row['item_id']]);
        $updated++;
    }
    return $updated;
}

/** Refresh normalized search text and coordinates after create/edit. */
function sync_item_search_and_geo(int $itemId, string $location, mixed $lat = null, mixed $lng = null): void
{
    update_search_norm($itemId);
    $coords = valid_coordinate_pair($lat, $lng)
        ? [(float) $lat, (float) $lng]
        : guess_coordinates($location);
    db()->prepare('UPDATE ITEMS SET latitude = :lat, longitude = :lng WHERE item_id = :id')
        ->execute([
            'lat' => $coords ? $coords[0] : null,
            'lng' => $coords ? $coords[1] : null,
            'id' => $itemId,
        ]);
}

/** Unique named LIKE parameter for native prepared statements. */
function like_token(string $value, array &$params, int &$idx): string
{
    $name = ':lk' . (++$idx);
    $params[$name] = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $value) . '%';
    return $name;
}

/** Great-circle distance in kilometres (used for radius map filtering). */
function haversine_km(float $lat1, float $lng1, float $lat2, float $lng2): float
{
    $dLat = deg2rad($lat2 - $lat1);
    $dLng = deg2rad($lng2 - $lng1);
    $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;
    return 2 * 6371.0 * atan2(sqrt($a), sqrt(max(0.0, 1 - $a)));
}

function valid_coordinate_pair(mixed $lat, mixed $lng): bool
{
    if ($lat === '' || $lat === null || $lng === '' || $lng === null) return false;
    if (!is_numeric($lat) || !is_numeric($lng)) return false;
    $la = (float) $lat;
    $lo = (float) $lng;
    return $la >= -90 && $la <= 90 && $lo >= -180 && $lo <= 180;
}
