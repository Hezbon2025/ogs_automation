-- sql/admin_extra.sql
USE ogs_automation;

CREATE TABLE IF NOT EXISTS system_settings (
  id INT AUTO_INCREMENT PRIMARY KEY,
  `key` VARCHAR(128) NOT NULL UNIQUE,
  `value` TEXT,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

INSERT IGNORE INTO system_settings (`key`,`value`)
VALUES
('password_min_length','8'),
('password_require_upper','1'),
('password_require_number','1'),
('password_require_special','1'),
('mfa_enabled','0'),
('backup_command',''),
('retention_months','36');
