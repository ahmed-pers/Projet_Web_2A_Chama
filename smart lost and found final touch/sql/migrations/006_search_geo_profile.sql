-- Additive migration: normalized search columns, map coordinates, profile verification, message images.
ALTER TABLE ITEMS
  ADD COLUMN title_norm TEXT NULL AFTER location,
  ADD COLUMN desc_norm TEXT NULL AFTER title_norm,
  ADD COLUMN search_norm TEXT NULL AFTER desc_norm,
  ADD COLUMN latitude DECIMAL(9,6) NULL AFTER search_norm,
  ADD COLUMN longitude DECIMAL(9,6) NULL AFTER latitude,
  ADD KEY idx_items_coords (latitude, longitude),
  ADD KEY idx_items_status_created (status, created_at);

ALTER TABLE USERS
  ADD COLUMN avatar VARCHAR(64) NULL AFTER role,
  ADD COLUMN email_verified TINYINT(1) NOT NULL DEFAULT 0 AFTER avatar,
  ADD COLUMN verification_token VARCHAR(64) NULL AFTER email_verified,
  ADD COLUMN verified_at TIMESTAMP NULL AFTER verification_token;

ALTER TABLE MESSAGES
  MODIFY COLUMN content TEXT NULL,
  ADD COLUMN image_name VARCHAR(64) NULL AFTER content,
  ADD KEY idx_messages_created (created_at);
