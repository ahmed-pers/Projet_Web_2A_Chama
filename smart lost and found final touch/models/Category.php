<?php
declare(strict_types=1);

function categories(): array
{
    return db()->query('SELECT category_id, name FROM CATEGORIES ORDER BY name')->fetchAll();
}
