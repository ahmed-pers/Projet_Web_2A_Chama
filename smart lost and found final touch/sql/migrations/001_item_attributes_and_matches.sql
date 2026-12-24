-- Phase 3: optional item attributes + rule-based match suggestions.
-- Additive only: no destructive statements against existing tables.

ALTER TABLE ITEMS
  ADD COLUMN brand VARCHAR(100) NULL AFTER title,
  ADD COLUMN color VARCHAR(60) NULL AFTER brand,
  ADD COLUMN marks TEXT NULL AFTER color;

CREATE TABLE IF NOT EXISTS ITEM_MATCHES (
    match_id INT PRIMARY KEY AUTO_INCREMENT,
    lost_item_id INT NOT NULL,
    found_item_id INT NOT NULL,
    score SMALLINT NOT NULL DEFAULT 0,
    reasons TEXT NOT NULL,
    status ENUM('suggested','dismissed') NOT NULL DEFAULT 'suggested',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    UNIQUE KEY uniq_match_pair (lost_item_id, found_item_id),
    KEY idx_match_lost (lost_item_id),
    KEY idx_match_found (found_item_id),
    KEY idx_match_status_score (status, score),

    CONSTRAINT fk_match_lost FOREIGN KEY (lost_item_id) REFERENCES ITEMS(item_id) ON DELETE CASCADE,
    CONSTRAINT fk_match_found FOREIGN KEY (found_item_id) REFERENCES ITEMS(item_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE INDEX idx_items_type_status ON ITEMS (type, status);
CREATE INDEX idx_items_category_date ON ITEMS (category_id, item_date);
