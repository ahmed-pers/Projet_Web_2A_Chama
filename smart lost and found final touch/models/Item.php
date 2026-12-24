<?php
declare(strict_types=1);

function get_item(int $id): ?array
{
    $sql = 'SELECT i.*, c.name AS category_name, u.full_name, u.email
            FROM ITEMS i
            JOIN CATEGORIES c ON c.category_id = i.category_id
            JOIN USERS u ON u.user_id = i.user_id
            WHERE i.item_id = :id';
    $stmt = db()->prepare($sql);
    $stmt->execute(['id' => $id]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function get_counts(): array
{
    $counts = ['total' => 0, 'lost' => 0, 'found' => 0, 'returned' => 0, 'users' => 0, 'messages' => 0];
    foreach (db()->query("SELECT type, status, COUNT(*) total FROM ITEMS GROUP BY type, status")->fetchAll() as $row) {
        $counts['total'] += (int) $row['total'];
        if (isset($counts[$row['type']])) $counts[$row['type']] += (int) $row['total'];
        if ($row['status'] === 'returned') $counts['returned'] += (int) $row['total'];
    }
    $counts['users'] = (int) db()->query('SELECT COUNT(*) FROM USERS')->fetchColumn();
    $counts['messages'] = (int) db()->query('SELECT COUNT(*) FROM MESSAGES')->fetchColumn();
    return $counts;
}

function fetch_items(string $action, string $typeFilter, int $categoryFilter, string $q): array
{
    $sql = 'SELECT i.*, c.name AS category_name, u.full_name, u.email
            FROM ITEMS i
            JOIN CATEGORIES c ON c.category_id = i.category_id
            JOIN USERS u ON u.user_id = i.user_id
            WHERE 1=1';
    $params = [];
    if ($action === 'my_items') {
        $sql .= ' AND i.user_id = :uid';
        $params['uid'] = (int) current_user()['user_id'];
    }
    if (in_array($typeFilter, ['lost', 'found'], true)) {
        $sql .= ' AND i.type = :type';
        $params['type'] = $typeFilter;
    }
    if ($categoryFilter > 0) {
        $sql .= ' AND i.category_id = :category_id';
        $params['category_id'] = $categoryFilter;
    }
    if ($q !== '') {
        $sql .= " AND (i.title LIKE :q ESCAPE '!' OR i.location LIKE :q2 ESCAPE '!' OR i.description LIKE :q3 ESCAPE '!' OR c.name LIKE :q4 ESCAPE '!' OR u.full_name LIKE :q5 ESCAPE '!')";
        $like = like_pattern($q);
        $params['q'] = $like; $params['q2'] = $like; $params['q3'] = $like; $params['q4'] = $like; $params['q5'] = $like;
    }
    $sql .= ' ORDER BY i.item_date DESC, i.item_id DESC';
    if ($action === 'home') $sql .= ' LIMIT 6';
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function create_item(array $data): int
{
    $stmt = db()->prepare('INSERT INTO ITEMS
        (user_id, category_id, type, title, brand, color, marks, description, location, item_date, status, contact)
        VALUES (:user_id, :category_id, :type, :title, :brand, :color, :marks, :description, :location, :item_date, :status, :contact)');
    $stmt->execute($data);
    return (int) db()->lastInsertId();
}

function update_item(int $id, array $data): void
{
    $data['id'] = $id;
    $stmt = db()->prepare('UPDATE ITEMS SET
        user_id = :user_id, category_id = :category_id, type = :type, title = :title,
        brand = :brand, color = :color, marks = :marks,
        description = :description, location = :location, item_date = :item_date,
        status = :status, contact = :contact
        WHERE item_id = :id');
    $stmt->execute($data);
}

function delete_item_by_id(int $id): void
{
    db()->prepare('DELETE FROM MESSAGES WHERE item_id = :id')->execute(['id' => $id]);
    db()->prepare('DELETE FROM ITEMS WHERE item_id = :id')->execute(['id' => $id]);
}

function mark_item_returned(int $id): void
{
    db()->prepare("UPDATE ITEMS SET status = 'returned' WHERE item_id = :id")->execute(['id' => $id]);
}
