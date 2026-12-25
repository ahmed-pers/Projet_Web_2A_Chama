-- Phase 4: in-app notifications (additive only; never drops or alters existing tables).
CREATE TABLE IF NOT EXISTS NOTIFICATIONS (
  notification_id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  type ENUM('match', 'message', 'status', 'system') NOT NULL DEFAULT 'system',
  item_id INT NULL,
  actor_id INT NULL,
  message_key VARCHAR(100) NOT NULL,
  message_args TEXT NULL,
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_notif_user_read (user_id, is_read, created_at),
  KEY idx_notif_item (item_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
