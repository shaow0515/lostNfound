-- Notification Management migration. Additive and safe to rerun.
CREATE TABLE IF NOT EXISTS notifications (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  user_id VARCHAR(64) NOT NULL,
  source_module VARCHAR(50) NOT NULL,
  source_event_id VARCHAR(100) NOT NULL,
  event_type VARCHAR(64) NOT NULL,
  title VARCHAR(160) NOT NULL,
  message VARCHAR(1000) NOT NULL,
  reference_type VARCHAR(50) NULL,
  reference_id VARCHAR(100) NULL,
  delivery_status VARCHAR(20) NOT NULL DEFAULT 'Delivered',
  delivered_at TIMESTAMP NULL,
  read_at TIMESTAMP NULL,
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL,
  UNIQUE KEY notifications_source_event_unique (source_module, source_event_id),
  INDEX notifications_recipient_history (user_id, created_at, id),
  INDEX notifications_recipient_unread (user_id, read_at, created_at),
  CONSTRAINT notifications_recipient_fk FOREIGN KEY (user_id) REFERENCES users(user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
