<?php
declare(strict_types=1);

/* Aggregated, read-only admin analytics derived from existing tables. */

/**
 * Real DB statistics, optionally scoped by date range and category.
 * Filters only affect item-derived metrics; user/message totals stay global.
 */
function admin_stats(array $filters = []): array
{
    $db = db();
    $dateFrom = (string) ($filters['date_from'] ?? '');
    $dateTo = (string) ($filters['date_to'] ?? '');
    $categoryId = (int) ($filters['category_id'] ?? 0);

    $itemWhere = ' WHERE 1=1';
    $itemParams = [];
    if ($dateFrom !== '') { $itemWhere .= ' AND item_date >= :df'; $itemParams['df'] = $dateFrom; }
    if ($dateTo !== '') { $itemWhere .= ' AND item_date <= :dt'; $itemParams['dt'] = $dateTo; }
    if ($categoryId > 0) { $itemWhere .= ' AND category_id = :cat'; $itemParams['cat'] = $categoryId; }

    $stmt = $db->prepare("SELECT
        COUNT(*) AS items_total,
        COALESCE(SUM(type = 'lost'), 0) AS items_lost,
        COALESCE(SUM(type = 'found'), 0) AS items_found,
        COALESCE(SUM(status = 'active'), 0) AS items_active,
        COALESCE(SUM(status = 'returned'), 0) AS items_returned
        FROM ITEMS" . $itemWhere);
    $stmt->execute($itemParams);
    $row = $stmt->fetch();
    $stats = [
        'items_total' => (int) ($row['items_total'] ?? 0),
        'items_lost' => (int) ($row['items_lost'] ?? 0),
        'items_found' => (int) ($row['items_found'] ?? 0),
        'items_active' => (int) ($row['items_active'] ?? 0),
        'items_returned' => (int) ($row['items_returned'] ?? 0),
    ];
    $stats['return_rate'] = $stats['items_total'] > 0
        ? (int) round($stats['items_returned'] * 100 / $stats['items_total']) : 0;

    $stats['users_total'] = (int) $db->query('SELECT COUNT(*) FROM USERS')->fetchColumn();
    $stats['messages_total'] = (int) $db->query('SELECT COUNT(*) FROM MESSAGES')->fetchColumn();
    $stats['photos_total'] = (int) $db->query('SELECT COUNT(*) FROM ITEM_IMAGES')->fetchColumn();
    $stats['matches_suggested'] = (int) $db->query("SELECT COUNT(*) FROM ITEM_MATCHES WHERE status = 'suggested'")->fetchColumn();
    $stats['matches_avg_score'] = (int) round((float) ($db->query('SELECT COALESCE(AVG(score), 0) FROM ITEM_MATCHES')->fetchColumn() ?: 0));
    $stats['reports_open'] = open_report_count();
    $stats['claims_pending'] = pending_claim_count();
    $stats['claims_approved'] = (int) $db->query("SELECT COUNT(*) FROM ITEM_CLAIMS WHERE status = 'approved'")->fetchColumn();

    // Matching success: share of reviewed claims that resulted in a confirmed return.
    $claimRow = $db->query("SELECT
        COALESCE(SUM(status = 'handed_over'), 0) AS handed_over,
        COALESCE(SUM(status IN ('handed_over', 'rejected')), 0) AS reviewed
        FROM ITEM_CLAIMS")->fetch();
    $stats['claims_handed_over'] = (int) ($claimRow['handed_over'] ?? 0);
    $stats['matching_success_rate'] = (int) ($claimRow['reviewed'] ?? 0) > 0
        ? (int) round($stats['claims_handed_over'] * 100 / (int) $claimRow['reviewed']) : 0;

    // Category distribution (scoped by date range when set)
    $catSql = "SELECT c.name, COUNT(i.item_id) AS n
        FROM CATEGORIES c
        LEFT JOIN ITEMS i ON i.category_id = c.category_id" .
        ($dateFrom !== '' || $dateTo !== '' ? ' AND 1=1' .
            ($dateFrom !== '' ? ' AND i.item_date >= :cdf' : '') .
            ($dateTo !== '' ? ' AND i.item_date <= :cdt' : '') : '') .
        ' GROUP BY c.category_id, c.name ORDER BY n DESC, c.name ASC';
    $catStmt = $db->prepare($catSql);
    if ($dateFrom !== '') $catStmt->bindValue(':cdf', $dateFrom);
    if ($dateTo !== '') $catStmt->bindValue(':cdt', $dateTo);
    $catStmt->execute();
    $stats['by_category'] = $catStmt->fetchAll();

    $monthStmt = $db->prepare("SELECT DATE_FORMAT(item_date, '%Y-%m') AS ym,
        COALESCE(SUM(type = 'lost'), 0) AS lost, COALESCE(SUM(type = 'found'), 0) AS found, COUNT(*) AS n
        FROM ITEMS" . $itemWhere . ' GROUP BY ym ORDER BY ym DESC LIMIT 12');
    $monthStmt->execute($itemParams);
    $stats['by_month'] = $monthStmt->fetchAll();

    $locStmt = $db->prepare('SELECT location, COUNT(*) AS n FROM ITEMS' . $itemWhere .
        ' GROUP BY location ORDER BY n DESC, location ASC LIMIT 6');
    $locStmt->execute($itemParams);
    $stats['by_location'] = $locStmt->fetchAll();

    $statusStmt = $db->prepare('SELECT status, COUNT(*) AS n FROM ITEMS' . $itemWhere .
        ' GROUP BY status ORDER BY n DESC');
    $statusStmt->execute($itemParams);
    $stats['by_status'] = $statusStmt->fetchAll();

    $stats['top_contributors'] = $db->query("SELECT u.full_name, u.email, COUNT(i.item_id) AS n
        FROM USERS u LEFT JOIN ITEMS i ON i.user_id = u.user_id
        GROUP BY u.user_id, u.full_name, u.email
        ORDER BY n DESC, u.full_name ASC LIMIT 5")->fetchAll();

    $stats['top_matches'] = $db->query("SELECT m.match_id, m.score,
        l.item_id AS lost_id, l.title AS lost_title, f.item_id AS found_id, f.title AS found_title
        FROM ITEM_MATCHES m
        JOIN ITEMS l ON l.item_id = m.lost_item_id
        JOIN ITEMS f ON f.item_id = m.found_item_id
        WHERE m.status = 'suggested'
        ORDER BY m.score DESC, m.match_id DESC LIMIT 5")->fetchAll();

    $stats['recent_activity'] = admin_recent_activity($filters, 10);

    return $stats;
}

/** Unified recent activity feed from real DB tables. */
function admin_recent_activity(array $filters = [], int $limit = 10): array
{
    $limit = max(1, min(40, $limit));
    $dateFrom = (string) ($filters['date_from'] ?? '');
    $dateTo = (string) ($filters['date_to'] ?? '');
    $categoryId = (int) ($filters['category_id'] ?? 0);

    // Each UNION branch needs unique named placeholders for native prepares.
    $scopes = [];
    $params = [];
    for ($n = 1; $n <= 4; $n++) {
        $scope = '';
        if ($categoryId > 0) { $scope .= " AND i.category_id = :cat{$n}"; $params["cat{$n}"] = $categoryId; }
        if ($dateFrom !== '') { $scope .= " AND i.item_date >= :df{$n}"; $params["df{$n}"] = $dateFrom; }
        if ($dateTo !== '') { $scope .= " AND i.item_date <= :dt{$n}"; $params["dt{$n}"] = $dateTo; }
        $scopes[$n] = $scope;
    }

    $stmt = db()->prepare("SELECT * FROM (
        SELECT i.created_at, 'item' AS kind, i.title AS label, u.full_name AS actor, i.item_id
        FROM ITEMS i JOIN USERS u ON u.user_id = i.user_id WHERE 1=1{$scopes[1]}
        UNION ALL
        SELECT m.created_at, 'message' AS kind, LEFT(m.content, 90) AS label, u.full_name AS actor, m.item_id
        FROM MESSAGES m
        JOIN ITEMS i ON i.item_id = m.item_id
        JOIN USERS u ON u.user_id = m.sender_id WHERE 1=1{$scopes[2]}
        UNION ALL
        SELECT r.returned_at AS created_at, 'return' AS kind, i.title AS label, u.full_name AS actor, r.item_id
        FROM ITEM_RETURNS r
        JOIN ITEMS i ON i.item_id = r.item_id
        JOIN USERS u ON u.user_id = r.confirmed_by WHERE 1=1{$scopes[3]}
        UNION ALL
        SELECT c.created_at, 'claim' AS kind, i.title AS label, u.full_name AS actor, c.item_id
        FROM ITEM_CLAIMS c
        JOIN ITEMS i ON i.item_id = c.item_id
        JOIN USERS u ON u.user_id = c.claimant_id WHERE 1=1{$scopes[4]}
    ) a ORDER BY created_at DESC, label DESC LIMIT {$limit}");
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/** Render a gold horizontal bar chart card from label/count rows. */
function render_bar_chart(string $title, array $rows, int $max, string $emptyKey = 'no_items'): void
{
    ?>
    <div class="chart-card">
      <h3><?= h(t($title)) ?></h3>
      <?php if (!$rows): ?>
        <p class="muted"><?= h(t($emptyKey)) ?></p>
      <?php else: ?>
        <?php foreach ($rows as $row):
          $label = (string) ($row['label'] ?? '');
          $value = (int) ($row['value'] ?? 0);
          $pct = $max > 0 ? (int) round($value * 100 / $max) : 0;
        ?>
          <div class="chart-bar-row">
            <span class="chart-label" title="<?= h($label) ?>"><?= h(mb_strimwidth($label, 0, 22, '...')) ?></span>
            <div class="chart-bar-track"><div class="chart-bar-fill" style="width: <?= max(2, $pct) ?>%"></div></div>
            <span class="chart-value"><?= $value ?></span>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
    <?php
}
