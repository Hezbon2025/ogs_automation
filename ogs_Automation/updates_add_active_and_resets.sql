-- sql/updates_add_active_and_resets.sql
USE ogs_automation;

-- add active column (default 1 = active)
ALTER TABLE users
  ADD COLUMN IF NOT EXISTS active TINYINT(1) NOT NULL DEFAULT 1 AFTER must_change_password;

-- create password_resets table
CREATE TABLE IF NOT EXISTS password_resets (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  token CHAR(64) NOT NULL UNIQUE,
  expires_at DATETIME NOT NULL,
  used TINYINT(1) DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Optional: make sure there is an index on users.gov_email if not already
ALTER TABLE users ADD INDEX IF NOT EXISTS idx_gov_email (gov_email);
