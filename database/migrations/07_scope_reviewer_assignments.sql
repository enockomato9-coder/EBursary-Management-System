-- Migration: 07_scope_reviewer_assignments.sql
-- Enforce location/programme consistency and persist stage-level reviewer assignments.

ALTER TABLE student_profiles
    ADD CONSTRAINT chk_student_profile_location_chain
        CHECK (
            (constituency_id IS NULL OR county_id IS NOT NULL)
            AND (ward_id IS NULL OR constituency_id IS NOT NULL)
        ),
    ADD CONSTRAINT fk_profile_constituency_county
        FOREIGN KEY (constituency_id, county_id)
        REFERENCES constituencies(id, county_id)
        ON DELETE RESTRICT
        ON UPDATE CASCADE,
    ADD CONSTRAINT fk_profile_ward_constituency
        FOREIGN KEY (ward_id, constituency_id)
        REFERENCES wards(id, constituency_id)
        ON DELETE RESTRICT
        ON UPDATE CASCADE;

ALTER TABLE bursary_programmes
    ADD CONSTRAINT chk_programme_geographic_scope
        CHECK (
            (programme_type = 'county' AND county_id IS NOT NULL AND constituency_id IS NULL)
            OR (programme_type = 'ng_cdf' AND county_id IS NULL AND constituency_id IS NOT NULL)
        );

ALTER TABLE application_periods
    ADD CONSTRAINT chk_application_period_dates
        CHECK (closing_date >= opening_date);

CREATE TABLE workflow_stage_assignments (
    workflow_stage_id BIGINT UNSIGNED NOT NULL,
    reviewer_id BIGINT UNSIGNED NOT NULL,
    assigned_by BIGINT UNSIGNED NULL,
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    assigned_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (workflow_stage_id, reviewer_id),
    CONSTRAINT fk_stage_assignment_stage
        FOREIGN KEY (workflow_stage_id)
        REFERENCES programme_workflow_stages(id)
        ON DELETE RESTRICT
        ON UPDATE CASCADE,
    CONSTRAINT fk_stage_assignment_reviewer
        FOREIGN KEY (reviewer_id)
        REFERENCES users(id)
        ON DELETE RESTRICT
        ON UPDATE CASCADE,
    CONSTRAINT fk_stage_assignment_assigned_by
        FOREIGN KEY (assigned_by)
        REFERENCES users(id)
        ON DELETE SET NULL
        ON UPDATE CASCADE,
    INDEX idx_stage_assignment_reviewer (reviewer_id, is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

ALTER TABLE application_reviews
    DROP FOREIGN KEY fk_review_workflow_stage,
    DROP INDEX idx_review_workflow_stage,
    MODIFY workflow_stage_id BIGINT UNSIGNED NOT NULL,
    ADD CONSTRAINT fk_review_stage_assignment
        FOREIGN KEY (workflow_stage_id, reviewer_id)
        REFERENCES workflow_stage_assignments(workflow_stage_id, reviewer_id)
        ON DELETE RESTRICT
        ON UPDATE CASCADE;
