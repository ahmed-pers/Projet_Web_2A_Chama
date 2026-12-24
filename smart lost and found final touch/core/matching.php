<?php
declare(strict_types=1);

/*
 * Transparent, rule-based matching (not AI/ML).
 * Every point has a fixed, explainable rule; reasons are stored for translation at render time.
 * A pair needs at least two meaningful content criteria AND a score >= 35 to be suggested;
 * a shared category alone is never enough to create a match.
 */

const MATCH_MIN_SCORE = 35;
const MATCH_MIN_CRITERIA = 2;

function match_normalize(string $value): string
{
    if (function_exists('search_normalize')) return search_normalize($value);
    $value = mb_strtolower($value, 'UTF-8');
    $value = preg_replace('/\p{Mn}+/u', '', $value) ?? $value;
    $value = preg_replace('/[^\p{L}\p{N}]+/u', ' ', $value) ?? '';
    return trim(preg_replace('/\s+/u', ' ', $value) ?? '');
}

function match_tokens(string $value): array
{
    $value = match_normalize($value);
    if ($value === '') return [];
    $tokens = array_filter(explode(' ', $value), static fn($t) => mb_strlen($t, 'UTF-8') >= 2);
    return array_values(array_unique($tokens));
}

/** Jaccard-style token similarity in percent (0..100). */
function match_token_similarity(array $a, array $b): int
{
    if (!$a || !$b) return 0;
    $common = array_intersect($a, $b);
    $union = array_unique(array_merge($a, $b));
    return (int) round(count($common) * 100 / max(1, count($union)));
}

function match_title_points(string $a, string $b): array
{
    $na = match_normalize($a);
    $nb = match_normalize($b);
    if ($na === '' || $nb === '') return [0, 0, []];
    if ($na === $nb) return [24, 1, [['key' => 'match_title_exact']]];

    $similarity = match_token_similarity(match_tokens($a), match_tokens($b));
    if ($similarity >= 50) {
        return [20, 1, [['key' => 'match_title_similar', 'args' => [$similarity]]]];
    }
    if ($similarity >= 25) {
        return [15, 1, [['key' => 'match_title_similar', 'args' => [$similarity]]]];
    }
    if ($similarity > 0) {
        return [8, 1, [['key' => 'match_title_overlap']]];
    }
    return [0, 0, []];
}

function match_description_points(string $a, string $b): array
{
    $ta = match_tokens($a);
    $tb = match_tokens($b);
    if (!$ta || !$tb) return [0, 0, []];

    $common = array_values(array_intersect($ta, $tb));
    if (!$common) return [0, 0, []];

    $similarity = match_token_similarity($ta, $tb);
    if (count($common) >= 3 && $similarity >= 30) {
        $points = min(18, 10 + (int) round($similarity / 10));
        return [$points, 1, [['key' => 'match_desc_similar', 'args' => [$similarity]]]];
    }
    if (count($common) >= 2) {
        return [10, 1, [['key' => 'match_desc_overlap', 'args' => [count($common)]]]];
    }
    return [4, 0, [['key' => 'match_desc_overlap', 'args' => [1]]]];
}

function match_location_points(string $a, string $b): array
{
    $na = match_normalize($a);
    $nb = match_normalize($b);
    if ($na === '' || $nb === '') return [0, 0, []];
    if ($na === $nb) return [14, 1, [['key' => 'match_same_location']]];

    $common = array_intersect(match_tokens($a), match_tokens($b));
    if ($common) return [7, 1, [['key' => 'match_nearby_location']]];
    return [0, 0, []];
}

function match_date_points(string $a, string $b): array
{
    $ts1 = strtotime($a);
    $ts2 = strtotime($b);
    if ($ts1 === false || $ts2 === false) return [0, 0, []];
    $days = (int) round(abs($ts1 - $ts2) / 86400);

    if ($days === 0) return [12, 1, [['key' => 'match_date_same']]];
    if ($days <= 3) return [8, 1, [['key' => 'match_date_near', 'args' => [$days]]]];
    if ($days <= 7) return [4, 1, [['key' => 'match_date_near', 'args' => [$days]]]];
    return [0, 0, []];
}

function score_item_match(array $a, array $b): array
{
    $score = 0;
    $criteria = 0;
    $reasons = [];

    // Category is supporting context only: worth a few points, never a match by itself.
    if ((int) $a['category_id'] === (int) $b['category_id']) {
        $score += 8;
        $reasons[] = ['key' => 'match_same_category'];
    }

    $parts = [
        match_title_points((string) $a['title'], (string) $b['title']),
        match_description_points(
            (string) ($a['description'] ?? '') . ' ' . (string) ($a['marks'] ?? ''),
            (string) ($b['description'] ?? '') . ' ' . (string) ($b['marks'] ?? '')
        ),
        match_location_points((string) $a['location'], (string) $b['location']),
        match_date_points((string) $a['item_date'], (string) $b['item_date']),
    ];
    foreach ($parts as [$points, $meaningful, $partReasons]) {
        $score += $points;
        $criteria += $meaningful;
        $reasons = array_merge($reasons, $partReasons);
    }

    $brandA = match_normalize((string) ($a['brand'] ?? ''));
    $brandB = match_normalize((string) ($b['brand'] ?? ''));
    if ($brandA !== '' && $brandA === $brandB) {
        $score += 8;
        $criteria++;
        $reasons[] = ['key' => 'match_same_brand'];
    }

    $colorA = match_normalize((string) ($a['color'] ?? ''));
    $colorB = match_normalize((string) ($b['color'] ?? ''));
    if ($colorA !== '' && $colorA === $colorB) {
        $score += 7;
        $criteria++;
        $reasons[] = ['key' => 'match_same_color'];
    }

    $marksA = match_tokens((string) ($a['marks'] ?? ''));
    $marksB = match_tokens((string) ($b['marks'] ?? ''));
    $sharedMarks = $marksA && $marksB ? array_intersect($marksA, $marksB) : [];
    if ($sharedMarks) {
        $points = min(10, count($sharedMarks) * 5);
        $score += $points;
        if (count($sharedMarks) >= 2) $criteria++;
        $reasons[] = ['key' => 'match_marks'];
    }

    $score = min(100, $score);
    $eligible = $score >= MATCH_MIN_SCORE && $criteria >= MATCH_MIN_CRITERIA;
    return ['score' => $eligible ? $score : 0, 'raw_score' => $score, 'criteria' => $criteria, 'reasons' => $eligible ? $reasons : []];
}

function notify_match_once(int $userId, string $key, array $args, int $itemId, ?int $actorId): void
{
    if (!function_exists('notification_exists') || notification_exists($userId, 'match', $key, $itemId, $actorId)) {
        return;
    }
    create_notification($userId, 'match', $key, $args, $itemId, $actorId);
}

function rebuild_matches_for_item(int $itemId, ?int $actorId = null): int
{
    $stmt = db()->prepare('SELECT * FROM ITEMS WHERE item_id = :id');
    $stmt->execute(['id' => $itemId]);
    $item = $stmt->fetch();
    if (!$item) return 0;

    $existingStmt = db()->prepare("SELECT lost_item_id, found_item_id FROM ITEM_MATCHES
        WHERE status = 'suggested' AND (lost_item_id = :id1 OR found_item_id = :id2)");
    $existingStmt->execute(['id1' => $itemId, 'id2' => $itemId]);
    $before = [];
    foreach ($existingStmt->fetchAll() as $row) {
        $before[(int) $row['lost_item_id'] . ':' . (int) $row['found_item_id']] = true;
    }

    // Remove only active system suggestions; keep user-dismissed pairs dismissed.
    $clear = db()->prepare("DELETE FROM ITEM_MATCHES
        WHERE status = 'suggested' AND (lost_item_id = :id1 OR found_item_id = :id2)");
    $clear->execute(['id1' => $itemId, 'id2' => $itemId]);

    if (($item['status'] ?? '') !== 'active') return 0;

    $opposite = ($item['type'] ?? '') === 'lost' ? 'found' : 'lost';
    $stmt = db()->prepare("SELECT * FROM ITEMS WHERE type = :type AND status = 'active' AND item_id <> :id");
    $stmt->execute(['type' => $opposite, 'id' => $itemId]);
    $candidates = $stmt->fetchAll();

    $saved = 0;
    foreach ($candidates as $candidate) {
        $result = score_item_match($item, $candidate);
        if ($result['score'] < MATCH_MIN_SCORE) continue;

        if (($item['type'] ?? '') === 'lost') {
            $lostId = (int) $item['item_id'];
            $foundId = (int) $candidate['item_id'];
        } else {
            $lostId = (int) $candidate['item_id'];
            $foundId = (int) $item['item_id'];
        }

        $pairKey = $lostId . ':' . $foundId;
        $statusStmt = db()->prepare('SELECT status FROM ITEM_MATCHES
            WHERE lost_item_id = :lost AND found_item_id = :found');
        $statusStmt->execute(['lost' => $lostId, 'found' => $foundId]);
        $previousStatus = $statusStmt->fetchColumn();
        if ($previousStatus === 'dismissed') continue;

        save_item_match($lostId, $foundId, (int) $result['score'], $result['reasons']);
        $saved++;

        if (isset($before[$pairKey])) continue;

        // Notify the owners once per newly suggested pair.
        $otherOwner = (int) $candidate['user_id'];
        if ($otherOwner > 0 && $otherOwner !== $actorId) {
            notify_match_once(
                $otherOwner,
                'notif_new_match',
                [(string) $item['title'], (int) $result['score']],
                (int) $item['item_id'],
                $actorId
            );
        }
        if ($actorId === null && $otherOwner !== (int) $item['user_id']) {
            notify_match_once(
                (int) $item['user_id'],
                'notif_new_match',
                [(string) $candidate['title'], (int) $result['score']],
                (int) $candidate['item_id'],
                $otherOwner
            );
        }
    }

    return $saved;
}
