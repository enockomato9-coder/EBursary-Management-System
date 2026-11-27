
-- Migration: 03_status_history.sql

CREATE TABLE application_status_history (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    application_id BIGINT UNSIGNED NOT NULL,
    previous_status ENUM(
        'draft',
        'submitted',
        'under_review',
        'incomplete',
        'returned',
        'verified',
        'recommended',
        'approved',
        'rejected',
        'allocated',
        'disbursed'
    ) NULL,
    new_status ENUM(
        'draft',
        'submitted',
        'under_review',
        'incomplete',
        'returned',
        'verified',
        'recommended',
        'approved',
        'rejected',
        'allocated',
        'disbursed'
    ) NOT NULL,
    changed_by BIGINT UNSIGNED,
    remarks TEXT,
    changed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (application_id)
        REFERENCES applications(id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,

    FOREIGN KEY (changed_by)
        REFERENCES users(id)
        ON DELETE SET NULL
        ON UPDATE CASCADE,

    INDEX idx_application_history (application_id, changed_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
