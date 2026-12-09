<?php
declare(strict_types=1);

function get_messages_for_item(int $itemId): array
{
    $stmt = db()->prepare('SELECT m.*, u.full_name, u.email FROM MESSAGES m JOIN USERS u ON u.user_id = m.sender_id WHERE m.item_id = :id ORDER BY m.message_id DESC');
    $stmt->execute(['id' => $itemId]);
    return $stmt->fetchAll();
}

function create_message(int $itemId, int $senderId, string $content): void
{
    $stmt = db()->prepare('INSERT INTO MESSAGES (item_id, sender_id, content) VALUES (:item_id, :sender_id, :content)');
    $stmt->execute(['item_id' => $itemId, 'sender_id' => $senderId, 'content' => $content]);
}

function all_messages(): array
{
    return db()->query('SELECT m.message_id, m.content, m.created_at, m.item_id, i.title AS item_title, u.full_name AS sender_name, u.email AS sender_email
        FROM MESSAGES m JOIN USERS u ON u.user_id = m.sender_id JOIN ITEMS i ON i.item_id = m.item_id ORDER BY m.message_id DESC')->fetchAll();
}

function delete_message_by_id(int $id): void
{
    db()->prepare('DELETE FROM MESSAGES WHERE message_id = :id')->execute(['id' => $id]);
}
