
-- Migration: 02_workflow.sql
-- Configurable approval stages for each bursary programme.

CREATE TABLE programme_workflow_stages (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    programme_id BIGINT UNSIGNED NOT NULL,
    stage_key VARCHAR(80) NOT NULL,
    stage_name VARCHAR(150) NOT NULL,
    stage_order SMALLINT UNSIGNED NOT NULL,
    assigned_role ENUM('reviewer', 'administrator', 'system_admin') NOT NULL,
    is_required BOOLEAN NOT NULL DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    UNIQUE (programme_id, stage_key),
    UNIQUE (programme_id, stage_order),

    FOREIGN KEY (programme_id)
        REFERENCES bursary_programmes(id)
        ON DELETE CASCADE
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
