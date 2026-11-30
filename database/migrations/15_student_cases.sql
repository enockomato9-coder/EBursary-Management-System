-- Migration: 15_student_cases.sql
-- Student complaints and appeals with staff assignment and status history.

CREATE TABLE student_cases (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    case_type ENUM('complaint', 'appeal') NOT NULL,
    student_id BIGINT UNSIGNED NOT NULL,
    application_id BIGINT UNSIGNED NULL,
    conversation_id BIGINT UNSIGNED NULL,
    assigned_to BIGINT UNSIGNED NULL,
    subject VARCHAR(200) NOT NULL,
    description TEXT NOT NULL,
    status ENUM(
        'submitted',
        'under_review',
        'awaiting_student',
        'resolved',
        'rejected',
        'withdrawn'
    ) NOT NULL DEFAULT 'submitted',
    priority ENUM('low', 'normal', 'high', 'urgent') NOT NULL DEFAULT 'normal',
    staff_response TEXT NULL,
    resolved_at TIMESTAMP NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_student_case_student
        FOREIGN KEY (student_id) REFERENCES users(id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_student_case_application
        FOREIGN KEY (application_id) REFERENCES applications(id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_student_case_conversation
        FOREIGN KEY (conversation_id) REFERENCES conversations(id)
        ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_student_case_assignee
        FOREIGN KEY (assigned_to) REFERENCES users(id)
        ON DELETE SET NULL ON UPDATE CASCADE,
    UNIQUE KEY uq_student_case_conversation (conversation_id),
    KEY idx_student_case_queue (status, priority, updated_at),
    KEY idx_student_case_student (student_id, created_at),
    KEY idx_student_case_application (application_id, case_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE student_case_history (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    case_id BIGINT UNSIGNED NOT NULL,
    previous_status ENUM(
        'submitted',
        'under_review',
        'awaiting_student',
        'resolved',
        'rejected',
        'withdrawn'
    ) NULL,
    new_status ENUM(
        'submitted',
        'under_review',
        'awaiting_student',
        'resolved',
        'rejected',
        'withdrawn'
    ) NOT NULL,
    changed_by BIGINT UNSIGNED NULL,
    remarks TEXT NULL,
    changed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_student_case_history_case
        FOREIGN KEY (case_id) REFERENCES student_cases(id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_student_case_history_user
        FOREIGN KEY (changed_by) REFERENCES users(id)
        ON DELETE SET NULL ON UPDATE CASCADE,
    KEY idx_student_case_history (case_id, changed_at, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
