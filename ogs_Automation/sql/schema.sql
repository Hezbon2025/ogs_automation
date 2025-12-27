-- ===============================================================
--   OGS AUTOMATION SYSTEM – COMPLETE DATABASE SCHEMA
--   Government Spokesperson Automation Platform
-- ===============================================================
--   MySQL 5.7+ / MariaDB 10.4+ Compatible
-- ===============================================================

CREATE DATABASE IF NOT EXISTS ogs_system DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ogs_system;

-- ===============================================================
-- USERS TABLE
-- Roles: writer, script_writer, editor, dept_admin, records_manager,
--        spokesperson, ict
-- ===============================================================

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(200) NOT NULL,
    gov_email VARCHAR(200) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('writer','script_writer','editor','dept_admin','records_manager','spokesperson','ict') NOT NULL,
    department VARCHAR(100) DEFAULT NULL,
    active TINYINT(1) DEFAULT 1,
    must_change_password TINYINT(1) DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ===============================================================
-- PASSWORD RESET TOKENS
-- ===============================================================

CREATE TABLE password_reset_tokens (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    token VARCHAR(255) NOT NULL UNIQUE,
    expires_at DATETIME NOT NULL,
    used TINYINT(1) DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ===============================================================
-- CONTENT TABLE
-- Status values:
--    draft, with_editor, editor_changes,
--    approved_by_editor, with_spokesperson,
--    approved, published, rejected
-- ===============================================================

CREATE TABLE content (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    body LONGTEXT NOT NULL,
    author_id INT NOT NULL,
    department VARCHAR(120) NOT NULL,
    status ENUM(
        'draft',
        'with_editor',
        'editor_changes',
        'approved_by_editor',
        'with_spokesperson',
        'approved',
        'published',
        'rejected'
    ) DEFAULT 'draft',
    editor_id INT DEFAULT NULL,
    spokesperson_id INT DEFAULT NULL,
    claimed_by INT DEFAULT NULL,
    claim_time DATETIME NULL,
    version_number INT NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL,
    FOREIGN KEY (author_id) REFERENCES users(id),
    FOREIGN KEY (claimed_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ===============================================================
-- CONTENT VERSION HISTORY (rollback support)
-- Each edit creates a snapshot before saving.
-- ===============================================================

CREATE TABLE content_versions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    content_id INT NOT NULL,
    saved_by INT NOT NULL,
    version_number INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    body LONGTEXT NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (content_id) REFERENCES content(id) ON DELETE CASCADE,
    FOREIGN KEY (saved_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ===============================================================
-- CONTENT HISTORY (status changes)
-- Used for audit + timeline UI
-- ===============================================================

CREATE TABLE content_history (
    id INT AUTO_INCREMENT PRIMARY KEY,
    content_id INT NOT NULL,
    changed_by INT NOT NULL,
    status_from VARCHAR(120) NULL,
    status_to VARCHAR(120) NOT NULL,
    notes TEXT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (content_id) REFERENCES content(id) ON DELETE CASCADE,
    FOREIGN KEY (changed_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ===============================================================
-- EDITOR CLAIMS TABLE
-- Helps editors "claim" and "release" content to prevent collisions
-- ===============================================================

CREATE TABLE editor_claims (
    id INT AUTO_INCREMENT PRIMARY KEY,
    content_id INT NOT NULL,
    editor_id INT NOT NULL,
    claimed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    released_at DATETIME NULL,
    active TINYINT(1) DEFAULT 1,
    FOREIGN KEY (content_id) REFERENCES content(id) ON DELETE CASCADE,
    FOREIGN KEY (editor_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ===============================================================
-- RECORDS MANAGER ARCHIVE TABLE
-- When content is published, RM archives metadata here
-- ===============================================================

CREATE TABLE records_archive (
    id INT AUTO_INCREMENT PRIMARY KEY,
    content_id INT NOT NULL,
    archived_by INT NOT NULL,
    archived_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    file_path VARCHAR(500) NULL,
    FOREIGN KEY (content_id) REFERENCES content(id),
    FOREIGN KEY (archived_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ===============================================================
-- ACCESS LOGS (authentication, actions)
-- ===============================================================

CREATE TABLE access_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT DEFAULT NULL,
    action VARCHAR(200) NULL,
    ip VARCHAR(64) NULL,
    user_agent VARCHAR(255) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ===============================================================
-- EMAIL NOTIFICATION LOG (optional)
-- Use this to troubleshoot SMTP issues
-- ===============================================================

CREATE TABLE email_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    recipient_email VARCHAR(150) NOT NULL,
    subject VARCHAR(255) NOT NULL,
    sent_by INT DEFAULT NULL,
    sent_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    status ENUM('sent','failed') DEFAULT 'sent',

    FOREIGN KEY (sent_by) REFERENCES users(id)
) ENGINE=InnoDB;


-- ===============================================================
-- DEPARTMENTS TABLE (optional)
-- For building better dashboards
-- ===============================================================

CREATE TABLE departments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(200) NOT NULL UNIQUE,
    manager_id INT DEFAULT NULL,
    FOREIGN KEY (manager_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ===============================================================
-- SAMPLE DEFAULT DATA (optional)
-- Remove if you want a clean install
-- ===============================================================

INSERT INTO users (full_name, gov_email, password_hash, role, department, active)
VALUES 
('ICT Administrator', 'ict.admin@ogs.go.ke', '$2y$10$placeholderhash', 'ict', 'ICT', 1);

CREATE TABLE events (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    description TEXT NULL,
    event_type ENUM('internal','editorial') NOT NULL,
    content_id INT NULL,
    department VARCHAR(120) NULL,
    start_datetime DATETIME NOT NULL,
    end_datetime DATETIME NULL,
    location VARCHAR(255) NULL,
    created_by INT NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL,
    FOREIGN KEY (created_by) REFERENCES users(id),
    FOREIGN KEY (content_id) REFERENCES content(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE task_assignments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    content_id INT NOT NULL,
    writer_id INT NOT NULL,
    assigned_by INT NOT NULL,

    status ENUM(
        'assigned',
        'accepted',
        'in_progress',
        'completed',
        'rejected'
    ) DEFAULT 'assigned',

    assigned_at DATETIME DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (content_id) REFERENCES content(id) ON DELETE CASCADE,
    FOREIGN KEY (writer_id) REFERENCES users(id),
    FOREIGN KEY (assigned_by) REFERENCES users(id)
) ENGINE=InnoDB;


CREATE TABLE deadline_changes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    content_id INT NOT NULL,
    old_deadline DATETIME NULL,
    new_deadline DATETIME NULL,
    changed_by INT NOT NULL,
    changed_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE deadline_changes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    content_id INT NOT NULL,
    old_deadline DATETIME DEFAULT NULL,
    new_deadline DATETIME DEFAULT NULL,
    changed_by INT NOT NULL,
    changed_at DATETIME DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (content_id) REFERENCES content(id),
    FOREIGN KEY (changed_by) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE audit_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    action VARCHAR(255) NOT NULL,
    reference_id INT DEFAULT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE content_files (
    id INT AUTO_INCREMENT PRIMARY KEY,
    content_id INT NOT NULL,
    uploaded_by INT NOT NULL,
    file_name VARCHAR(255) NOT NULL,
    file_path VARCHAR(500) NOT NULL,
    version INT NOT NULL,
    file_role ENUM('draft','edited','final') NOT NULL,
    uploaded_at DATETIME DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (content_id) REFERENCES content(id),
    FOREIGN KEY (uploaded_by) REFERENCES users(id)
);
INSERT INTO users (full_name, email, password, role, department) VALUES
('ICT Administrator', 'ict@ogs.go.ke',
'$2y$10$wH5nQmJ4lYwK8R7zQ6fM4OqgE0G9F0Fq0nXQ4zQ9L5Y0KX8YxYk9C',
'ict', NULL),

('Department Admin', 'deptadmin@ogs.go.ke',
'$2y$10$wH5nQmJ4lYwK8R7zQ6fM4OqgE0G9F0Fq0nXQ4zQ9L5Y0KX8YxYk9C',
'dept_admin', 'Communication'),

('Editor One', 'editor@ogs.go.ke',
'$2y$10$wH5nQmJ4lYwK8R7zQ6fM4OqgE0G9F0Fq0nXQ4zQ9L5Y0KX8YxYk9C',
'editor', 'Communication'),

('Writer One', 'writer1@ogs.go.ke',
'$2y$10$wH5nQmJ4lYwK8R7zQ6fM4OqgE0G9F0Fq0nXQ4zQ9L5Y0KX8YxYk9C',
'writer', 'Communication'),

('Writer Two', 'writer2@ogs.go.ke',
'$2y$10$wH5nQmJ4lYwK8R7zQ6fM4OqgE0G9F0Fq0nXQ4zQ9L5Y0KX8YxYk9C',
'writer', 'Communication'),

('Records Manager', 'records@ogs.go.ke',
'$2y$10$wH5nQmJ4lYwK8R7zQ6fM4OqgE0G9F0Fq0nXQ4zQ9L5Y0KX8YxYk9C',
'records_manager', NULL),

('Government Spokesperson', 'spokesperson@ogs.go.ke',
'$2y$10$wH5nQmJ4lYwK8R7zQ6fM4OqgE0G9F0Fq0nXQ4zQ9L5Y0KX8YxYk9C',
'spokesperson', NULL);

INSERT INTO content
(title, summary, department, content_type, status, created_by, author_id, assigned_at, deadline)
VALUES
(
'Government Response on Fuel Prices',
'Official response regarding recent fuel price adjustments.',
'Communication',
'press_release',
'assigned',
2,
4,
NOW(),
DATE_ADD(NOW(), INTERVAL 5 DAY)
),

(
'Presidential Address on National Unity',
'Speech draft for upcoming national address.',
'Communication',
'speech',
'assigned',
2,
5,
NOW(),
DATE_ADD(NOW(), INTERVAL 7 DAY)
);

INSERT INTO task_assignments
(content_id, writer_id, assigned_by, status)
VALUES
(1, 4, 3, 'assigned'),
(2, 5, 3, 'assigned');

INSERT INTO content_files
(content_id, uploaded_by, file_name, file_path, version, file_role)
VALUES
(
1,
4,
'v1_draft.docx',
'/storage/content/1/v1_draft.docx',
1,
'draft'
),

(
1,
3,
'v2_edited.docx',
'/storage/content/1/v2_edited.docx',
2,
'edited'
);

INSERT INTO deadline_changes
(content_id, old_deadline, new_deadline, changed_by)
VALUES
(
1,
DATE_ADD(NOW(), INTERVAL 3 DAY),
DATE_ADD(NOW(), INTERVAL 5 DAY),
3
);

INSERT INTO email_logs
(recipient_email, subject, sent_by, status)
VALUES
(
'writer1@ogs.go.ke',
'New Assignment: Government Response on Fuel Prices',
3,
'sent'
);

INSERT INTO audit_logs
(user_id, action, reference_id)
VALUES
(3, 'Assigned content to writer', 1),
(4, 'Uploaded draft document', 1),
(3, 'Extended content deadline', 1);
