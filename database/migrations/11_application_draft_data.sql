-- Migration: 11_application_draft_data.sql
-- Persist partial form values so a student can safely resume an application.

ALTER TABLE application_progress
    ADD COLUMN draft_data LONGTEXT NULL AFTER completed_steps;
