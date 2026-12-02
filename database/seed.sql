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
