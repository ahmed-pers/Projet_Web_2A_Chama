<?php
declare(strict_types=1);

/*
 * Ownership claim review and verified handover workflow.
 * active -> (claim approved by owner/admin) -> pending_handover
 *        -> (handover code or owner/admin confirmation) -> returned + ITEM_RETURNS
 * Direct transitions to "returned" are never accepted.
 */

function record_status_history(int $itemId, ?string $oldStatus, string $newStatus, int $actorId, string $note = ''): void
{
    $stmt = db()->prepare('INSERT INTO ITEM_STATUS_HISTORY (item_id, old_status, new_status, actor_id, note)
        VALUES (:item, :old, :new, :actor, :note)');
    $stmt->execute([
        'item' => $itemId,
        'old' => $oldStatus,
        'new' => $newStatus,
        'actor' => $actorId > 0 ? $actorId : null,
        'note' => mb_substr($note, 0, 250),
    ]);
}

function item_status_history(int $itemId): array
{
    $stmt = db()->prepare('SELECT s.*, u.full_name AS actor_name
        FROM ITEM_STATUS_HISTORY s
        LEFT JOIN USERS u ON u.user_id = s.actor_id
        WHERE s.item_id = :item
        ORDER BY s.created_at DESC, s.history_id DESC LIMIT 20');
    $stmt->execute(['item' => $itemId]);
    return $stmt->fetchAll();
}

function delete_status_history_for_item(int $itemId): void
{
    db()->prepare('DELETE FROM ITEM_STATUS_HISTORY WHERE item_id = :item')->execute(['item' => $itemId]);
}

function claims_for_item(int $itemId): array
{
    $stmt = db()->prepare('SELECT c.*, u.full_name AS claimant_name
        FROM ITEM_CLAIMS c JOIN USERS u ON u.user_id = c.claimant_id
        WHERE c.item_id = :item ORDER BY c.created_at DESC, c.claim_id DESC');
    $stmt->execute(['item' => $itemId]);
    return $stmt->fetchAll();
}

function generate_handover_code(): string
{
    return strtoupper(bin2hex(random_bytes(3)));
}

function review_claim(int $claimId, string $decision, int $actorId): array
{
    if (!in_array($decision, ['approved', 'rejected'], true)) {
        return ['ok' => false, 'error' => 'invalid_action'];
    }
    $stmt = db()->prepare('SELECT c.*, i.user_id AS owner_id, i.title, i.status AS item_status
        FROM ITEM_CLAIMS c JOIN ITEMS i ON i.item_id = c.item_id
        WHERE c.claim_id = :id');
    $stmt->execute(['id' => $claimId]);
    $claim = $stmt->fetch();
    if (!$claim) return ['ok' => false, 'error' => 'claim_not_found'];

    $actor = find_user_by_id($actorId);
    $isOwner = (int) $claim['owner_id'] === $actorId;
    $isAdmin = $actor && (($actor['role'] ?? '') === 'admin');
    if (!$isOwner && !$isAdmin) return ['ok' => false, 'error' => 'owner_only'];
    if (($claim['status'] ?? '') !== 'pending') return ['ok' => false, 'error' => 'claim_already_reviewed'];
    if (($claim['item_status'] ?? '') !== 'active') return ['ok' => false, 'error' => 'claim_closed'];

    $itemId = (int) $claim['item_id'];
    $claimantId = (int) $claim['claimant_id'];

    if ($decision === 'rejected') {
        db()->prepare("UPDATE ITEM_CLAIMS SET status = 'rejected', reviewed_by = :actor, reviewed_at = CURRENT_TIMESTAMP
            WHERE claim_id = :id")
            ->execute(['actor' => $actorId, 'id' => $claimId]);
        create_notification($claimantId, 'status', 'notif_claim_rejected', [(string) $claim['title']], $itemId, $actorId);
        return ['ok' => true, 'code' => ''];
    }

    $code = generate_handover_code();
    db()->prepare("UPDATE ITEM_CLAIMS SET status = 'approved', handover_code = :code,
        reviewed_by = :actor, reviewed_at = CURRENT_TIMESTAMP WHERE claim_id = :id")
        ->execute(['code' => $code, 'actor' => $actorId, 'id' => $claimId]);
    db()->prepare("UPDATE ITEMS SET status = 'pending_handover', handover_claim_id = :claim WHERE item_id = :id")
        ->execute(['claim' => $claimId, 'id' => $itemId]);
    record_status_history($itemId, 'active', 'pending_handover', $actorId, 'claim_approved');

    // Other pending claims cannot compete with an approved handover.
    $others = db()->prepare("SELECT claim_id, claimant_id FROM ITEM_CLAIMS
        WHERE item_id = :item AND claim_id <> :claim AND status = 'pending'");
    $others->execute(['item' => $itemId, 'claim' => $claimId]);
    foreach ($others->fetchAll() as $other) {
        db()->prepare("UPDATE ITEM_CLAIMS SET status = 'rejected', reviewed_by = :actor, reviewed_at = CURRENT_TIMESTAMP
            WHERE claim_id = :id")
            ->execute(['actor' => $actorId, 'id' => (int) $other['claim_id']]);
        create_notification((int) $other['claimant_id'], 'status', 'notif_claim_rejected', [(string) $claim['title']], $itemId, $actorId);
    }

    create_notification($claimantId, 'status', 'notif_handover_code', [(string) $claim['title'], $code], $itemId, $actorId);
    return ['ok' => true, 'code' => $code];
}

function confirm_handover(int $itemId, int $actorId, string $code = ''): array
{
    $stmt = db()->prepare('SELECT * FROM ITEMS WHERE item_id = :id');
    $stmt->execute(['id' => $itemId]);
    $item = $stmt->fetch();
    if (!$item) return ['ok' => false, 'error' => 'not_found'];
    if (($item['status'] ?? '') !== 'pending_handover') return ['ok' => false, 'error' => 'handover_not_pending'];

    $claimId = (int) ($item['handover_claim_id'] ?? 0);
    $claimStmt = db()->prepare('SELECT * FROM ITEM_CLAIMS WHERE claim_id = :id');
    $claimStmt->execute(['id' => $claimId]);
    $claim = $claimStmt->fetch();
    if (!$claim) return ['ok' => false, 'error' => 'claim_not_found'];

    $actor = find_user_by_id($actorId);
    $isOwner = (int) $item['user_id'] === $actorId;
    $isAdmin = $actor && (($actor['role'] ?? '') === 'admin');
    $isClaimant = (int) $claim['claimant_id'] === $actorId;
    if (!$isOwner && !$isAdmin && !$isClaimant) return ['ok' => false, 'error' => 'owner_only'];

    if ($isClaimant && !$isOwner && !$isAdmin) {
        $expected = strtoupper(trim((string) $claim['handover_code']));
        $supplied = strtoupper(trim($code));
        if ($expected === '' || $supplied !== $expected) {
            return ['ok' => false, 'error' => 'invalid_handover_code'];
        }
    }

    db()->prepare("UPDATE ITEMS SET status = 'returned' WHERE item_id = :id")->execute(['id' => $itemId]);
    db()->prepare("UPDATE ITEM_CLAIMS SET status = 'handed_over' WHERE claim_id = :id")->execute(['id' => $claimId]);
    db()->prepare('INSERT IGNORE INTO ITEM_RETURNS (item_id, claim_id, owner_id, recipient_id, confirmed_by)
        VALUES (:item, :claim, :owner, :recipient, :actor)')
        ->execute([
            'item' => $itemId,
            'claim' => $claimId,
            'owner' => (int) $item['user_id'],
            'recipient' => (int) $claim['claimant_id'],
            'actor' => $actorId,
        ]);
    record_status_history($itemId, 'pending_handover', 'returned', $actorId, 'handover_confirmed');
    rebuild_matches_for_item($itemId, $actorId);

    $recipients = [(int) $item['user_id'] => true, (int) $claim['claimant_id'] => true];
    $senders = db()->prepare('SELECT DISTINCT sender_id FROM MESSAGES WHERE item_id = :id');
    $senders->execute(['id' => $itemId]);
    foreach ($senders->fetchAll() as $row) $recipients[(int) $row['sender_id']] = true;
    unset($recipients[$actorId], $recipients[0]);
    foreach (array_keys($recipients) as $uid) {
        if (!notification_exists($uid, 'status', 'notif_item_returned', $itemId, $actorId)) {
            create_notification($uid, 'status', 'notif_item_returned', [(string) $item['title']], $itemId, $actorId);
        }
    }

    return ['ok' => true];
}

function returned_count_for_user(int $userId): int
{
    $stmt = db()->prepare('SELECT COUNT(*) FROM ITEM_RETURNS WHERE owner_id = :uid1 OR recipient_id = :uid2');
    $stmt->execute(['uid1' => $userId, 'uid2' => $userId]);
    return (int) $stmt->fetchColumn();
}
