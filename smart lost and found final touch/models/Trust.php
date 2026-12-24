<?php
declare(strict_types=1);

/* Trust & safety: item reports and ownership claim review. */

const REPORT_REASONS = ['spam', 'suspicious', 'wrong_info', 'duplicate', 'other'];

function report_reasons(): array
{
    return REPORT_REASONS;
}

function create_item_report(int $itemId, int $reporterId, string $reason, string $details): bool
{
    if (!in_array($reason, REPORT_REASONS, true)) $reason = 'other';
    $dup = db()->prepare("SELECT 1 FROM ITEM_REPORTS
        WHERE item_id = :item AND reporter_id = :uid AND status = 'open' LIMIT 1");
    $dup->execute(['item' => $itemId, 'uid' => $reporterId]);
    if ($dup->fetchColumn() !== false) return false;

    $limit = db()->prepare("SELECT COUNT(*) FROM ITEM_REPORTS WHERE reporter_id = :uid AND status = 'open'");
    $limit->execute(['uid' => $reporterId]);
    if ((int) $limit->fetchColumn() >= 5) return false;

    $stmt = db()->prepare('INSERT INTO ITEM_REPORTS (item_id, reporter_id, reason, details)
        VALUES (:item, :uid, :reason, :details)');
    return $stmt->execute(['item' => $itemId, 'uid' => $reporterId, 'reason' => $reason, 'details' => $details]);
}

function reports_for_admin(string $status = ''): array
{
    $sql = "SELECT r.*, i.title AS item_title, u.full_name AS reporter_name, u.email AS reporter_email
        FROM ITEM_REPORTS r
        JOIN ITEMS i ON i.item_id = r.item_id
        JOIN USERS u ON u.user_id = r.reporter_id";
    $params = [];
    if (in_array($status, ['open', 'reviewed', 'dismissed'], true)) {
        $sql .= ' WHERE r.status = :status';
        $params['status'] = $status;
    }
    $sql .= ' ORDER BY r.status = "open" DESC, r.created_at DESC, r.report_id DESC';
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function open_report_count(): int
{
    $stmt = db()->prepare("SELECT COUNT(*) FROM ITEM_REPORTS WHERE status = 'open'");
    $stmt->execute();
    return (int) $stmt->fetchColumn();
}

function update_report_status(int $reportId, string $status): bool
{
    if (!in_array($status, ['open', 'reviewed', 'dismissed'], true)) return false;
    $stmt = db()->prepare('UPDATE ITEM_REPORTS SET status = :status WHERE report_id = :id');
    $stmt->execute(['status' => $status, 'id' => $reportId]);
    return $stmt->rowCount() > 0;
}

function create_item_claim(int $itemId, int $claimantId, string $proof): bool
{
    $dup = db()->prepare("SELECT 1 FROM ITEM_CLAIMS
        WHERE item_id = :item AND claimant_id = :uid AND status = 'pending' LIMIT 1");
    $dup->execute(['item' => $itemId, 'uid' => $claimantId]);
    if ($dup->fetchColumn() !== false) return false;

    $limit = db()->prepare("SELECT COUNT(*) FROM ITEM_CLAIMS WHERE claimant_id = :uid AND status = 'pending'");
    $limit->execute(['uid' => $claimantId]);
    if ((int) $limit->fetchColumn() >= 3) return false;

    $stmt = db()->prepare('INSERT INTO ITEM_CLAIMS (item_id, claimant_id, proof)
        VALUES (:item, :uid, :proof)');
    return $stmt->execute(['item' => $itemId, 'uid' => $claimantId, 'proof' => $proof]);
}

function claim_for_user_and_item(int $itemId, int $userId): array|false
{
    $stmt = db()->prepare('SELECT * FROM ITEM_CLAIMS
        WHERE item_id = :item AND claimant_id = :uid ORDER BY claim_id DESC LIMIT 1');
    $stmt->execute(['item' => $itemId, 'uid' => $userId]);
    return $stmt->fetch();
}

function claims_for_user(int $userId): array
{
    $stmt = db()->prepare("SELECT c.*, i.title AS item_title, i.status AS item_status
        FROM ITEM_CLAIMS c JOIN ITEMS i ON i.item_id = c.item_id
        WHERE c.claimant_id = :uid ORDER BY c.created_at DESC, c.claim_id DESC LIMIT 20");
    $stmt->execute(['uid' => $userId]);
    return $stmt->fetchAll();
}

function claims_for_admin(string $status = ''): array
{
    $sql = "SELECT c.*, i.title AS item_title, i.status AS item_status,
        u.full_name AS claimant_name, u.email AS claimant_email
        FROM ITEM_CLAIMS c
        JOIN ITEMS i ON i.item_id = c.item_id
        JOIN USERS u ON u.user_id = c.claimant_id";
    $params = [];
    if (in_array($status, ['pending', 'approved', 'rejected'], true)) {
        $sql .= ' WHERE c.status = :status';
        $params['status'] = $status;
    }
    $sql .= ' ORDER BY c.status = "pending" DESC, c.created_at DESC, c.claim_id DESC';
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function pending_claim_count(): int
{
    $stmt = db()->prepare("SELECT COUNT(*) FROM ITEM_CLAIMS WHERE status = 'pending'");
    $stmt->execute();
    return (int) $stmt->fetchColumn();
}

function update_claim_status(int $claimId, string $status, int $adminId): bool
{
    if (!in_array($status, ['approved', 'rejected'], true)) return false;
    return review_claim($claimId, $status, $adminId)['ok'];
}

function delete_trust_for_item(int $itemId): void
{
    db()->prepare('DELETE FROM ITEM_REPORTS WHERE item_id = :id')->execute(['id' => $itemId]);
    db()->prepare('DELETE FROM ITEM_CLAIMS WHERE item_id = :id')->execute(['id' => $itemId]);
}

function delete_trust_for_user(int $userId): void
{
    db()->prepare('DELETE FROM ITEM_REPORTS WHERE reporter_id = :uid')->execute(['uid' => $userId]);
    db()->prepare('DELETE FROM ITEM_CLAIMS WHERE claimant_id = :uid OR reviewed_by = :uid2')
        ->execute(['uid' => $userId, 'uid2' => $userId]);
}
