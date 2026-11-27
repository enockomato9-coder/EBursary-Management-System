-- Migration: 09_administrator_configuration.sql
-- Optional administrative budgeting fields for bursary programmes and periods.

ALTER TABLE bursary_programmes
    ADD COLUMN budget_amount DECIMAL(14,2) UNSIGNED NULL AFTER eligibility_criteria;

ALTER TABLE application_periods
    ADD COLUMN period_budget DECIMAL(14,2) UNSIGNED NULL AFTER closing_date;
