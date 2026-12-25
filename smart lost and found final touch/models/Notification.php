<?php
declare(strict_types=1);

/* In-app notifications. Message keys + JSON args are translated at render time. */

function create_notification(
    int $userId,
    string $type,
    string $key,
    array $args = [],
    ?int $itemId = null,
    ?int $actorId = null
): void {
    if ($userId <= 0) return;
    if (!in_array($type, ['match', 'message', 'status', 'system'], true)) $type = 'system';
    $json = json_encode($args, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if (!is_string($json)) $json = '[]';

    $stmt = db()->prepare('INSERT INTO NOTIFICATIONS
        (user_id, type, item_id, actor_id, message_key, message_args)
        VALUES (:uid, :type, :item_id, :actor_id, :message_key, :message_args)');
    $stmt->execute([
        'uid' => $userId,
        'type' => $type,
        'item_id' => $itemId,
        'actor_id' => $actorId,
        'message_key' => $key,
        'message_args' => $json,
    ]);
}

/** Prevent duplicate in-app notifications for the same event. */
function notification_exists(
    int $userId,
    string $type,
    string $key,
    ?int $itemId = null,
    ?int $actorId = null
): bool {
    $sql = 'SELECT 1 FROM NOTIFICATIONS WHERE user_id = :uid AND type = :type AND message_key = :key';
    $params = ['uid' => $userId, 'type' => $type, 'key' => $key];
    if ($itemId !== null) {
        $sql .= ' AND item_id = :item';
        $params['item'] = $itemId;
    } else {
        $sql .= ' AND item_id IS NULL';
    }
    if ($actorId !== null) {
        $sql .= ' AND actor_id = :actor';
        $params['actor'] = $actorId;
    } else {
        $sql .= ' AND actor_id IS NULL';
    }
    $sql .= ' LIMIT 1';
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchColumn() !== false;
}

function notifications_for_user(int $userId, int $limit = 40): array
{
    $limit = max(1, min(100, $limit));
    $stmt = db()->prepare("SELECT n.*, u.full_name AS actor_name
        FROM NOTIFICATIONS n
        LEFT JOIN USERS u ON u.user_id = n.actor_id
        WHERE n.user_id = :uid
        ORDER BY n.is_read ASC, n.created_at DESC, n.notification_id DESC
        LIMIT {$limit}");
    $stmt->execute(['uid' => $userId]);
    return $stmt->fetchAll();
}

function unread_notification_count(int $userId): int
{
    $stmt = db()->prepare('SELECT COUNT(*) FROM NOTIFICATIONS WHERE user_id = :uid AND is_read = 0');
    $stmt->execute(['uid' => $userId]);
    return (int) $stmt->fetchColumn();
}

function mark_notification_read(int $notificationId, int $userId): bool
{
    $stmt = db()->prepare('UPDATE NOTIFICATIONS SET is_read = 1
        WHERE notification_id = :nid AND user_id = :uid');
    $stmt->execute(['nid' => $notificationId, 'uid' => $userId]);
    return $stmt->rowCount() > 0;
}

function mark_all_notifications_read(int $userId): void
{
    $stmt = db()->prepare('UPDATE NOTIFICATIONS SET is_read = 1 WHERE user_id = :uid AND is_read = 0');
    $stmt->execute(['uid' => $userId]);
}

function delete_notifications_for_item(int $itemId): void
{
    db()->prepare('DELETE FROM NOTIFICATIONS WHERE item_id = :id')->execute(['id' => $itemId]);
}

function delete_notifications_for_user(int $userId): void
{
    db()->prepare('DELETE FROM NOTIFICATIONS WHERE user_id = :uid1 OR actor_id = :uid2')
        ->execute(['uid1' => $userId, 'uid2' => $userId]);
}
