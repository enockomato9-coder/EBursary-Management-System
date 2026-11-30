-- Migration: 14_application_review_cycles.sql
-- Allow a corrected application to pass through the same review stages again
-- while preserving every review from earlier submission cycles.

ALTER TABLE applications
    ADD COLUMN review_cycle SMALLINT UNSIGNED NOT NULL DEFAULT 1
        AFTER submission_date;

ALTER TABLE application_reviews
    ADD COLUMN review_cycle SMALLINT UNSIGNED NOT NULL DEFAULT 1
        AFTER workflow_stage_id,
    ADD KEY idx_review_cycle_stage (application_id, review_cycle, workflow_stage_id);
