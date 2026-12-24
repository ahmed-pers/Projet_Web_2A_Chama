<?php
declare(strict_types=1);

/* Rule-based match persistence. Reasons are stored as structured JSON so every language can render them. */

function save_item_match(int $lostItemId, int $foundItemId, int $score, array $reasons): void
{
    $json = json_encode($reasons, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if (!is_string($json)) $json = '[]';

    $stmt = db()->prepare('INSERT INTO ITEM_MATCHES (lost_item_id, found_item_id, score, reasons, status)
        VALUES (:lost, :found, :score, :reasons, "suggested")
        ON DUPLICATE KEY UPDATE
            score = VALUES(score),
            reasons = VALUES(reasons),
            updated_at = CURRENT_TIMESTAMP');
    $stmt->execute([
        'lost' => $lostItemId,
        'found' => $foundItemId,
        'score' => max(0, min(100, $score)),
        'reasons' => $json,
    ]);
}

function matches_for_item(int $itemId, int $limit = 6): array
{
    $limit = max(1, min(50, $limit));
    $stmt = db()->prepare("SELECT m.match_id, m.score, m.reasons, m.created_at, m.lost_item_id, m.found_item_id,
        CASE WHEN m.lost_item_id = :id1 THEN m.found_item_id ELSE m.lost_item_id END AS other_id,
        CASE WHEN m.lost_item_id = :id2 THEN fi.title ELSE li.title END AS other_title,
        CASE WHEN m.lost_item_id = :id3 THEN fi.type ELSE li.type END AS other_type,
        CASE WHEN m.lost_item_id = :id4 THEN fi.location ELSE li.location END AS other_location,
        CASE WHEN m.lost_item_id = :id5 THEN fi.item_date ELSE li.item_date END AS other_date
        FROM ITEM_MATCHES m
        JOIN ITEMS li ON li.item_id = m.lost_item_id
        JOIN ITEMS fi ON fi.item_id = m.found_item_id
        WHERE (m.lost_item_id = :id6 OR m.found_item_id = :id7) AND m.status = 'suggested'
        ORDER BY m.score DESC, m.created_at DESC LIMIT {$limit}");
    $stmt->execute([
        'id1' => $itemId, 'id2' => $itemId, 'id3' => $itemId, 'id4' => $itemId,
        'id5' => $itemId, 'id6' => $itemId, 'id7' => $itemId,
    ]);
    return $stmt->fetchAll();
}

function matches_for_user(int $userId, int $limit = 50): array
{
    $limit = max(1, min(100, $limit));
    $stmt = db()->prepare("SELECT m.match_id, m.score, m.reasons, m.created_at, m.lost_item_id, m.found_item_id,
        li.user_id AS lost_owner, fi.user_id AS found_owner,
        li.title AS lost_title, fi.title AS found_title,
        li.type AS lost_type, fi.type AS found_type,
        li.location AS lost_location, fi.location AS found_location,
        li.item_date AS lost_date, fi.item_date AS found_date
        FROM ITEM_MATCHES m
        JOIN ITEMS li ON li.item_id = m.lost_item_id
        JOIN ITEMS fi ON fi.item_id = m.found_item_id
        WHERE (li.user_id = :uid1 OR fi.user_id = :uid2) AND m.status = 'suggested'
        ORDER BY m.score DESC, m.created_at DESC LIMIT {$limit}");
    $stmt->execute(['uid1' => $userId, 'uid2' => $userId]);
    return $stmt->fetchAll();
}

function match_count_for_user(int $userId): int
{
    $stmt = db()->prepare("SELECT COUNT(*) FROM ITEM_MATCHES m
        JOIN ITEMS li ON li.item_id = m.lost_item_id
        JOIN ITEMS fi ON fi.item_id = m.found_item_id
        WHERE (li.user_id = :uid1 OR fi.user_id = :uid2) AND m.status = 'suggested'");
    $stmt->execute(['uid1' => $userId, 'uid2' => $userId]);
    return (int) $stmt->fetchColumn();
}

function dismiss_item_match(int $matchId, int $userId): bool
{
    $stmt = db()->prepare("UPDATE ITEM_MATCHES m
        JOIN ITEMS li ON li.item_id = m.lost_item_id
        JOIN ITEMS fi ON fi.item_id = m.found_item_id
        SET m.status = 'dismissed'
        WHERE m.match_id = :mid AND m.status = 'suggested'
          AND (li.user_id = :uid1 OR fi.user_id = :uid2)");
    $stmt->execute(['mid' => $matchId, 'uid1' => $userId, 'uid2' => $userId]);
    return $stmt->rowCount() > 0;
}
