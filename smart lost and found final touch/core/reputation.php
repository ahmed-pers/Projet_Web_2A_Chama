<?php
declare(strict_types=1);

/*
 * Transparent, explainable reputation and public activity.
 * Never exposes private account fields (email, token, password hash, role).
 */

function reputation_for_user(int $userId): array
{
    $db = db();
    $stmt = $db->prepare('SELECT COUNT(*) FROM ITEMS WHERE user_id = :uid');
    $stmt->execute(['uid' => $userId]);
    $itemsReported = (int) $stmt->fetchColumn();

    $itemsReturned = returned_count_for_user($userId);

    $stmt = $db->prepare("SELECT COUNT(*) FROM ITEM_CLAIMS
        WHERE claimant_id = :uid AND status = 'handed_over'");
    $stmt->execute(['uid' => $userId]);
    $successfulClaims = (int) $stmt->fetchColumn();

    $stmt = $db->prepare("SELECT COUNT(*) FROM ITEM_REPORTS r
        JOIN ITEMS i ON i.item_id = r.item_id
        WHERE i.user_id = :uid AND r.status = 'open'");
    $stmt->execute(['uid' => $userId]);
    $openReports = (int) $stmt->fetchColumn();

    $stmt = $db->prepare('SELECT COUNT(*) FROM MESSAGES WHERE sender_id = :uid');
    $stmt->execute(['uid' => $userId]);
    $messagesSent = (int) $stmt->fetchColumn();

    $user = find_user_by_id($userId);
    $verified = !empty($user['email_verified']);
    $days = 0;
    if ($user && !empty($user['created_at'])) {
        $days = max(0, (int) floor((time() - strtotime((string) $user['created_at'])) / 86400));
    }

    // Explainable score: base 50, verified +20, verified returns +10 each (max +20),
    // reporting activity +2 each (max +10), tenure +5 (over 30 days),
    // open reports on the user's items -15 each.
    $score = 50
        + ($verified ? 20 : 0)
        + min(20, $itemsReturned * 10)
        + min(10, $itemsReported * 2)
        + ($days >= 30 ? 5 : 0)
        - min(45, $openReports * 15);
    $score = max(0, min(100, $score));

    if ($score >= 85) $tier = 'trusted';
    elseif ($score >= 65) $tier = 'reliable';
    elseif ($score >= 45) $tier = 'member';
    else $tier = 'new';

    return [
        'score' => $score,
        'tier' => $tier,
        'verified' => $verified,
        'items_reported' => $itemsReported,
        'items_returned' => $itemsReturned,
        'successful_claims' => $successfulClaims,
        'open_reports' => $openReports,
        'messages_sent' => $messagesSent,
        'account_days' => $days,
    ];
}

/** Public activity feed (no private user data, limited to the current user's own profile). */
function user_activity_for_user(int $userId, int $limit = 12): array
{
    $limit = max(1, min(50, $limit));
    $stmt = db()->prepare("SELECT * FROM (
        SELECT i.created_at, 'item' AS kind, i.title AS label, i.location AS detail, i.item_id
        FROM ITEMS i WHERE i.user_id = :uid1
        UNION ALL
        SELECT r.returned_at AS created_at, 'return' AS kind, i.title AS label,
               u.full_name AS detail, i.item_id
        FROM ITEM_RETURNS r
        JOIN ITEMS i ON i.item_id = r.item_id
        JOIN USERS u ON u.user_id = r.recipient_id
        WHERE r.owner_id = :uid2 OR r.recipient_id = :uid3
        UNION ALL
        SELECT m.created_at, 'message' AS kind, i.title AS label,
               LEFT(m.content, 120) AS detail, i.item_id
        FROM MESSAGES m JOIN ITEMS i ON i.item_id = m.item_id
        WHERE m.sender_id = :uid4
    ) a ORDER BY created_at DESC LIMIT {$limit}");
    $stmt->execute([
        'uid1' => $userId, 'uid2' => $userId,
        'uid3' => $userId, 'uid4' => $userId,
    ]);
    return $stmt->fetchAll();
}
