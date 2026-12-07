-- Additive settings table. Re-running retains existing settings.
CREATE TABLE IF NOT EXISTS system_settings (
  setting_key VARCHAR(64) NOT NULL PRIMARY KEY,
  setting_value VARCHAR(1000) NOT NULL,
  updated_at TIMESTAMP NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT IGNORE INTO system_settings (setting_key, setting_value) VALUES
  ('registration_enabled', '1'),
  ('maintenance_enabled', '0'),
  ('maintenance_text', '');
