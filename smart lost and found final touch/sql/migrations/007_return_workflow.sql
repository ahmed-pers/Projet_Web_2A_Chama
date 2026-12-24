-- Additive migration: ownership claim review, pending handover, return records and status history.
ALTER TABLE ITEMS
  MODIFY COLUMN status ENUM('active', 'pending_handover', 'returned') NOT NULL DEFAULT 'active',
  ADD COLUMN handover_claim_id INT NULL AFTER status;

ALTER TABLE ITEM_CLAIMS
  MODIFY COLUMN status ENUM('pending', 'approved', 'rejected', 'handed_over') NOT NULL DEFAULT 'pending',
  ADD COLUMN handover_code VARCHAR(12) NULL AFTER proof;

CREATE TABLE IF NOT EXISTS ITEM_STATUS_HISTORY (
  history_id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  item_id INT NOT NULL,
  old_status VARCHAR(24) NULL,
  new_status VARCHAR(24) NOT NULL,
  actor_id INT NULL,
  note VARCHAR(255) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_history_item (item_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ITEM_RETURNS (
  return_id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  item_id INT NOT NULL,
  claim_id INT NULL,
  owner_id INT NOT NULL,
  recipient_id INT NOT NULL,
  confirmed_by INT NOT NULL,
  returned_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_return_item (item_id),
  KEY idx_return_owner (owner_id),
  KEY idx_return_recipient (recipient_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
