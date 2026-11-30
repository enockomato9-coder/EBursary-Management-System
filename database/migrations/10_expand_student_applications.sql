-- 1. Personal information captured for each application.
CREATE TABLE IF NOT EXISTS application_personal_details (
    application_id BIGINT(20) UNSIGNED NOT NULL,
    date_of_birth DATE NULL,
    gender VARCHAR(30) NULL,
    national_id VARCHAR(30) NULL,
    disability_status VARCHAR(100) NULL,
    disability_details TEXT NULL,
    PRIMARY KEY (application_id),
    CONSTRAINT fk_app_personal_application
        FOREIGN KEY (application_id)
        REFERENCES applications(id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. Residence information.
-- Existing county, constituency and ward IDs are retained.
CREATE TABLE IF NOT EXISTS application_residences (
    application_id BIGINT(20) UNSIGNED NOT NULL,
    county_id BIGINT(20) UNSIGNED NULL,
    constituency_id BIGINT(20) UNSIGNED NULL,
    ward_id BIGINT(20) UNSIGNED NULL,
    location_name VARCHAR(150) NULL,
    sub_location_name VARCHAR(150) NULL,
    village_or_estate VARCHAR(150) NULL,
    physical_address VARCHAR(255) NULL,
    PRIMARY KEY (application_id),
    CONSTRAINT fk_app_residence_application
        FOREIGN KEY (application_id)
        REFERENCES applications(id)
        ON DELETE CASCADE,
    CONSTRAINT fk_app_residence_county
        FOREIGN KEY (county_id)
        REFERENCES counties(id)
        ON DELETE RESTRICT,
    CONSTRAINT fk_app_residence_constituency
        FOREIGN KEY (constituency_id)
        REFERENCES constituencies(id)
        ON DELETE RESTRICT,
    CONSTRAINT fk_app_residence_ward
        FOREIGN KEY (ward_id)
        REFERENCES wards(id)
        ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. Parent and guardian information.
CREATE TABLE IF NOT EXISTS application_guardians (
    id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
    application_id BIGINT(20) UNSIGNED NOT NULL,
    guardian_type VARCHAR(50) NOT NULL DEFAULT 'parent_guardian',
    full_name VARCHAR(150) NOT NULL,
    relationship_to_student VARCHAR(80) NOT NULL,
    phone VARCHAR(30) NOT NULL,
    alternative_phone VARCHAR(30) NULL,
    emergency_contact VARCHAR(30) NOT NULL,
    occupation VARCHAR(150) NULL,
    residential_location VARCHAR(255) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_app_guardian_application (application_id),
    CONSTRAINT fk_app_guardian_application
        FOREIGN KEY (application_id)
        REFERENCES applications(id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 4. Education information.
-- Flexible fields accommodate primary, secondary and university.
CREATE TABLE IF NOT EXISTS application_education (
    application_id BIGINT(20) UNSIGNED NOT NULL,
    education_level VARCHAR(50) NOT NULL,
    institution_name VARCHAR(200) NOT NULL,
    class_or_grade VARCHAR(80) NULL,
    education_pathway VARCHAR(150) NULL,
    admission_number VARCHAR(100) NULL,
    course VARCHAR(150) NULL,
    faculty VARCHAR(150) NULL,
    year_of_study TINYINT(3) UNSIGNED NULL,
    kcse_index_number VARCHAR(80) NULL,
    examination_year YEAR NULL,
    expected_completion_year YEAR NULL,
    PRIMARY KEY (application_id),
    CONSTRAINT fk_app_education_application
        FOREIGN KEY (application_id)
        REFERENCES applications(id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 5. Financial circumstances.
CREATE TABLE IF NOT EXISTS application_financial_details (
    application_id BIGINT(20) UNSIGNED NOT NULL,
    household_size TINYINT UNSIGNED NULL,
    dependants_count TINYINT UNSIGNED NULL,
    primary_income_source VARCHAR(150) NULL,
    parent_or_guardian_occupation VARCHAR(150) NULL,
    estimated_monthly_household_income DECIMAL(12,2) NULL,
    other_financial_assistance VARCHAR(255) NULL,
    financial_challenges TEXT NULL,
    PRIMARY KEY (application_id),
    CONSTRAINT fk_app_financial_application
        FOREIGN KEY (application_id)
        REFERENCES applications(id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 6. Application progress.
-- Allows the student to save and resume the multi-step form.
CREATE TABLE IF NOT EXISTS application_progress (
    application_id BIGINT(20) UNSIGNED NOT NULL,
    current_step TINYINT UNSIGNED NOT NULL DEFAULT 1,
    completed_steps TEXT NULL,
    last_saved_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (application_id),
    CONSTRAINT fk_app_progress_application
        FOREIGN KEY (application_id)
        REFERENCES applications(id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 7. Snapshot metadata.
-- The submitted application will be preserved independently
-- of later changes to the reusable student profile.
CREATE TABLE IF NOT EXISTS application_snapshots (
    id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
    application_id BIGINT(20) UNSIGNED NOT NULL,
    snapshot_data LONGTEXT NOT NULL,
    snapshot_version SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_application_snapshot (application_id),
    CONSTRAINT fk_app_snapshot_application
        FOREIGN KEY (application_id)
        REFERENCES applications(id)
        ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
