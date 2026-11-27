
-- Migration: 05_review_stages.sql

ALTER TABLE application_reviews
    ADD COLUMN workflow_stage_id BIGINT UNSIGNED NULL AFTER reviewer_id,
    ADD CONSTRAINT fk_review_workflow_stage
        FOREIGN KEY (workflow_stage_id)
        REFERENCES programme_workflow_stages(id)
        ON DELETE RESTRICT
        ON UPDATE CASCADE,
    ADD INDEX idx_review_workflow_stage (workflow_stage_id);
