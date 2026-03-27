-- Add Stripe columns to users table
ALTER TABLE users ADD COLUMN stripe_customer_id VARCHAR(255) DEFAULT NULL AFTER is_admin;
ALTER TABLE users ADD COLUMN stripe_subscription_id VARCHAR(255) DEFAULT NULL AFTER stripe_customer_id;

-- Add missing indexes for performance
ALTER TABLE alerts ADD INDEX idx_user_id (user_id);
ALTER TABLE user_deal_history ADD INDEX idx_user_id (user_id);

-- Track if user has set a real password (vs OAuth random hash)
ALTER TABLE users ADD COLUMN has_password TINYINT(1) DEFAULT 1 AFTER stripe_subscription_id;
-- Existing OAuth users (Google/Steam) don't have a real password
UPDATE users SET has_password = 0 WHERE (google_id IS NOT NULL OR steam_id IS NOT NULL) AND has_password = 1;
-- Users who registered with email DO have a real password
UPDATE users SET has_password = 1 WHERE google_id IS NULL AND steam_id IS NULL;

-- Audit log table for admin actions
CREATE TABLE IF NOT EXISTS admin_audit_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    admin_user_id INT NOT NULL,
    action VARCHAR(50) NOT NULL,
    target_user_id INT DEFAULT NULL,
    details TEXT DEFAULT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (admin_user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_admin (admin_user_id),
    INDEX idx_created (created_at)
);
