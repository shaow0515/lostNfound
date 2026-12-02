-- Fresh demo database script; generated educational scaffold.
-- For a new database only. Use SETUP.bat for repeatable setup that preserves records.
CREATE DATABASE IF NOT EXISTS tulfms CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE tulfms;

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

-- Generated demo fixtures. Never presented as actual student records.
-- Insert initial fixtures only into a fresh database; SETUP.bat handles this check.
INSERT INTO lost_reporters (user_id, name, created_at, updated_at) VALUES
('DEMO001', 'Demo Student A', NOW(), NOW()),
('DEMO002', 'Demo Student B', NOW(), NOW());

INSERT INTO lost_reports (id, user_id, title, category, description, location, lost_date, status, created_at, updated_at) VALUES
(1, 'DEMO001', 'Black laptop sleeve', 'Electronics', 'A black 14-inch laptop sleeve with a small green fabric tag near the zip. No laptop was inside.', 'Main Library, Level 2', CURDATE() - INTERVAL 1 DAY, 'Open', NOW() - INTERVAL 1 DAY, NOW()),
(2, 'DEMO002', 'Blue water bottle', 'Other', 'A dark blue reusable metal water bottle with a silver lid and a small mountain sticker.', 'Sports Complex', CURDATE() - INTERVAL 2 DAY, 'Open', NOW() - INTERVAL 2 DAY, NOW()),
(3, 'DEMO001', 'Silver keys with green keyring', 'Keys', 'Three silver keys on a green circular keyring. The keyring has a small leaf symbol.', 'Block K, Ground Floor', CURDATE() - INTERVAL 2 DAY, 'Open', NOW() - INTERVAL 3 DAY, NOW()),
(4, 'DEMO002', 'Brown notebook', 'Books & Stationery', 'An A5 brown notebook with a plain cover and a black elastic strap. The first page has a blue bookmark.', 'Canteen, Table Area', CURDATE() - INTERVAL 3 DAY, 'Open', NOW() - INTERVAL 4 DAY, NOW()),
(5, 'DEMO001', 'Grey canvas tote bag', 'Bags', 'A grey canvas tote bag with a white star design and a small outside pocket.', 'Bus Stop A', CURDATE() - INTERVAL 4 DAY, 'Open', NOW() - INTERVAL 5 DAY, NOW()),
(6, 'DEMO002', 'Green pencil case', 'Books & Stationery', 'A green pencil case with two compartments and a small white zip pull.', 'Tutorial Room B204', CURDATE() - INTERVAL 5 DAY, 'Withdrawn', NOW() - INTERVAL 6 DAY, NOW());

UPDATE lost_reports SET withdrawal_reason = 'Found the pencil case in my backpack.' WHERE id = 6;
INSERT INTO lost_report_events (report_id, action, message, created_at, updated_at)
SELECT id, 'Submitted', 'Lost-item report submitted and open for matching.', created_at, created_at FROM lost_reports;
INSERT INTO lost_report_events (report_id, action, message, created_at, updated_at) VALUES
(6, 'Withdrawn', 'Found the pencil case in my backpack.', NOW(), NOW());
