<?php
declare(strict_types=1);

/* Per-user message read receipts and conversation summaries. */

function mark_messages_read_for_item(int $itemId, int $userId): void
{
    $stmt = db()->prepare('INSERT IGNORE INTO MESSAGE_READS (message_id, user_id)
        SELECT m.message_id, :uid FROM MESSAGES m
        WHERE m.item_id = :item AND m.sender_id <> :uid2');
    $stmt->execute(['uid' => $userId, 'item' => $itemId, 'uid2' => $userId]);
}

function unread_messages_for_user(int $userId): int
{
    $stmt = db()->prepare('SELECT COUNT(*) FROM MESSAGES m
        JOIN ITEMS i ON i.item_id = m.item_id
        LEFT JOIN MESSAGE_READS r ON r.message_id = m.message_id AND r.user_id = :uid2
        WHERE (i.user_id = :uid OR m.sender_id = :uid3)
          AND m.sender_id <> :uid4 AND r.message_id IS NULL');
    $stmt->execute(['uid' => $userId, 'uid2' => $userId, 'uid3' => $userId, 'uid4' => $userId]);
    return (int) $stmt->fetchColumn();
}

function unread_messages_for_item(int $itemId, int $userId): int
{
    $stmt = db()->prepare('SELECT COUNT(*) FROM MESSAGES m
        LEFT JOIN MESSAGE_READS r ON r.message_id = m.message_id AND r.user_id = :uid2
        WHERE m.item_id = :item AND m.sender_id <> :uid AND r.message_id IS NULL');
    $stmt->execute(['uid' => $userId, 'uid2' => $userId, 'item' => $itemId]);
    return (int) $stmt->fetchColumn();
}

function is_message_unread(int $messageId, int $userId, int $senderId): bool
{
    if ($senderId === $userId) return false;
    $stmt = db()->prepare('SELECT 1 FROM MESSAGE_READS WHERE message_id = :mid AND user_id = :uid');
    $stmt->execute(['mid' => $messageId, 'uid' => $userId]);
    return $stmt->fetchColumn() === false;
}

/** Number of recipients who have read a given message (read receipt). */
function read_count_for_message(int $messageId): int
{
    $stmt = db()->prepare('SELECT COUNT(*) FROM MESSAGE_READS WHERE message_id = :mid');
    $stmt->execute(['mid' => $messageId]);
    return (int) $stmt->fetchColumn();
}

function conversations_for_user(int $userId, int $limit = 50): array
{
    $limit = max(1, min(100, $limit));
    $stmt = db()->prepare("SELECT i.item_id, i.title, i.type, i.status,
        COALESCE((SELECT u.full_name FROM MESSAGES m4
                  JOIN USERS u ON u.user_id = m4.sender_id
                  WHERE m4.item_id = i.item_id AND m4.sender_id <> :uid
                  ORDER BY m4.message_id DESC LIMIT 1), iu.full_name) AS other_name,
        COALESCE((SELECT u.avatar FROM MESSAGES m5
                  JOIN USERS u ON u.user_id = m5.sender_id
                  WHERE m5.item_id = i.item_id AND m5.sender_id <> :uid6
                  ORDER BY m5.message_id DESC LIMIT 1), iu.avatar) AS other_avatar,
        COALESCE((SELECT u.email_verified FROM MESSAGES m6
                  JOIN USERS u ON u.user_id = m6.sender_id
                  WHERE m6.item_id = i.item_id AND m6.sender_id <> :uid7
                  ORDER BY m6.message_id DESC LIMIT 1), iu.email_verified) AS other_verified,
        lm.content AS last_content, lm.image_name AS last_image, lm.created_at AS last_at,
        (SELECT COUNT(*) FROM MESSAGES m2
         LEFT JOIN MESSAGE_READS r2 ON r2.message_id = m2.message_id AND r2.user_id = :uid2
         WHERE m2.item_id = i.item_id AND m2.sender_id <> :uid3 AND r2.message_id IS NULL) AS unread
        FROM ITEMS i
        JOIN USERS iu ON iu.user_id = i.user_id
        JOIN MESSAGES lm ON lm.message_id = (
            SELECT MAX(m.message_id) FROM MESSAGES m WHERE m.item_id = i.item_id)
        WHERE i.user_id = :uid4
           OR EXISTS (SELECT 1 FROM MESSAGES m3 WHERE m3.item_id = i.item_id AND m3.sender_id = :uid5)
        ORDER BY lm.created_at DESC, lm.message_id DESC
        LIMIT {$limit}");
    $stmt->execute([
        'uid' => $userId, 'uid2' => $userId, 'uid3' => $userId,
        'uid4' => $userId, 'uid5' => $userId, 'uid6' => $userId, 'uid7' => $userId,
    ]);
    return $stmt->fetchAll();
}

function delete_reads_for_item(int $itemId): void
{
    $stmt = db()->prepare('DELETE r FROM MESSAGE_READS r
        JOIN MESSAGES m ON m.message_id = r.message_id WHERE m.item_id = :id');
    $stmt->execute(['id' => $itemId]);
}

function delete_reads_for_message(int $messageId): void
{
    db()->prepare('DELETE FROM MESSAGE_READS WHERE message_id = :id')->execute(['id' => $messageId]);
}

function delete_reads_for_user(int $userId): void
{
    db()->prepare('DELETE FROM MESSAGE_READS WHERE user_id = :uid')->execute(['uid' => $userId]);
}
