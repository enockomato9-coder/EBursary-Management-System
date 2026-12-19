
-- EBursary Management System
-- Migration: 01_core.sql

-- 1. USERS
CREATE TABLE users (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(150) NOT NULL,
    email VARCHAR(190) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('student', 'reviewer', 'administrator', 'system_admin') NOT NULL DEFAULT 'student',
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    email_verified_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. COUNTIES
CREATE TABLE counties (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    county_code VARCHAR(10) UNIQUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. CONSTITUENCIES
CREATE TABLE constituencies (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    county_id BIGINT UNSIGNED NOT NULL,
    name VARCHAR(120) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (county_id, name),
    UNIQUE KEY uq_constituencies_id_county (id, county_id),
    FOREIGN KEY (county_id) REFERENCES counties(id)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 4. WARDS
CREATE TABLE wards (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    constituency_id BIGINT UNSIGNED NOT NULL,
    name VARCHAR(120) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (constituency_id, name),
    UNIQUE KEY uq_wards_id_constituency (id, constituency_id),
    FOREIGN KEY (constituency_id) REFERENCES constituencies(id)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 5. STUDENT PROFILES
CREATE TABLE student_profiles (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL UNIQUE,
    admission_number VARCHAR(100) UNIQUE,
    institution_name VARCHAR(200) NOT NULL,
    course VARCHAR(150),
    study_level VARCHAR(100),
    year_of_study TINYINT UNSIGNED,
    phone VARCHAR(30),
    county_id BIGINT UNSIGNED,
    constituency_id BIGINT UNSIGNED,
    ward_id BIGINT UNSIGNED,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (county_id) REFERENCES counties(id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    FOREIGN KEY (constituency_id) REFERENCES constituencies(id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    FOREIGN KEY (ward_id) REFERENCES wards(id)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 6. BURSARY PROGRAMMES
CREATE TABLE bursary_programmes (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(200) NOT NULL,
    programme_type ENUM('county', 'ng_cdf') NOT NULL,
    description TEXT,
    county_id BIGINT UNSIGNED,
    constituency_id BIGINT UNSIGNED,
    eligibility_criteria TEXT,
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    created_by BIGINT UNSIGNED,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_programme_type_name (programme_type, name),
    FOREIGN KEY (county_id) REFERENCES counties(id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    FOREIGN KEY (constituency_id) REFERENCES constituencies(id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(id)
        ON DELETE SET NULL ON UPDATE CASCADE,
    INDEX idx_programme_type (programme_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 7. APPLICATION PERIODS
CREATE TABLE application_periods (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    programme_id BIGINT UNSIGNED NOT NULL,
    period_name VARCHAR(150) NOT NULL,
    opening_date DATE NOT NULL,
    closing_date DATE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (programme_id, period_name),
    FOREIGN KEY (programme_id) REFERENCES bursary_programmes(id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    INDEX idx_period_dates (programme_id, opening_date, closing_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 8. APPLICATIONS
CREATE TABLE applications (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    student_id BIGINT UNSIGNED NOT NULL,
    period_id BIGINT UNSIGNED NOT NULL,
    application_number VARCHAR(50) NOT NULL UNIQUE,
    requested_amount DECIMAL(12,2) UNSIGNED,
    allocated_amount DECIMAL(12,2) UNSIGNED,
    status ENUM(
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
    ) NOT NULL DEFAULT 'draft',
    submission_date TIMESTAMP NULL,
    disbursed_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE (student_id, period_id),
    FOREIGN KEY (student_id) REFERENCES student_profiles(user_id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    FOREIGN KEY (period_id) REFERENCES application_periods(id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    INDEX idx_application_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 9. APPLICATION DOCUMENTS
CREATE TABLE application_documents (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    application_id BIGINT UNSIGNED NOT NULL,
    document_type VARCHAR(100) NOT NULL,
    original_filename VARCHAR(255) NOT NULL,
    stored_filename VARCHAR(255) NOT NULL,
    storage_path VARCHAR(500) NOT NULL COMMENT 'Relative path under private storage; never a public URL',
    mime_type VARCHAR(100) NOT NULL,
    file_size BIGINT UNSIGNED NOT NULL,
    uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (application_id) REFERENCES applications(id)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 10. APPLICATION REVIEWS
CREATE TABLE application_reviews (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    application_id BIGINT UNSIGNED NOT NULL,
    reviewer_id BIGINT UNSIGNED NOT NULL,
    decision ENUM(
        'pending',
        'incomplete',
        'verified',
        'recommended',
        'approved',
        'rejected',
        'returned'
    ) NOT NULL DEFAULT 'pending',
    comments TEXT,
    reviewed_at TIMESTAMP NULL DEFAULT NULL,
    FOREIGN KEY (application_id) REFERENCES applications(id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (reviewer_id) REFERENCES users(id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    INDEX idx_review_application (application_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 11. NOTIFICATIONS
CREATE TABLE notifications (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    title VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    is_read BOOLEAN NOT NULL DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    INDEX idx_notification_user (user_id, is_read)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 12. AUDIT LOGS
CREATE TABLE audit_logs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED,
    action VARCHAR(150) NOT NULL,
    entity_type VARCHAR(100),
    entity_id BIGINT UNSIGNED,
    details TEXT,
    ip_address VARCHAR(45),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
        ON DELETE SET NULL ON UPDATE CASCADE,
    INDEX idx_audit_user (user_id),
    INDEX idx_audit_entity (entity_type, entity_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
