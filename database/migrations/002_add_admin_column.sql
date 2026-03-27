ALTER TABLE users ADD COLUMN is_admin TINYINT(1) DEFAULT 0 AFTER plan;
-- Set user id=2 as admin
UPDATE users SET is_admin = 1 WHERE id = 2;
