-- Module owner: Yang Ji Yuan.
-- Generated educational scaffold. Contributor: ChatGPT; student author to review.
-- MySQL schema. Safe to rerun; no DROP, DELETE, or TRUNCATE statements.
CREATE TABLE IF NOT EXISTS lost_reporters (
  user_id VARCHAR(64) NOT NULL PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS lost_reports (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  user_id VARCHAR(64) NOT NULL,
  title VARCHAR(120) NOT NULL,
  category VARCHAR(50) NOT NULL,
  description TEXT NOT NULL,
  location VARCHAR(160) NOT NULL,
  lost_date DATE NOT NULL,
  status VARCHAR(20) NOT NULL DEFAULT 'Open',
  photo_path VARCHAR(100) NULL,
  withdrawal_reason VARCHAR(500) NULL,
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL,
  INDEX lost_owner_status (user_id, status),
  INDEX lost_status_date (status, created_at),
  INDEX lost_category (category),
  CONSTRAINT lost_report_owner_fk FOREIGN KEY (user_id) REFERENCES lost_reporters(user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS lost_report_events (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  report_id BIGINT UNSIGNED NOT NULL,
  action VARCHAR(30) NOT NULL,
  message VARCHAR(500) NOT NULL,
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL,
  INDEX lost_event_report (report_id),
  CONSTRAINT lost_event_report_fk FOREIGN KEY (report_id) REFERENCES lost_reports(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
