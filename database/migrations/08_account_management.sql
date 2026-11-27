-- Migration: 08_account_management.sql
-- Usernames support username-or-email sign-in; forced password changes are
-- used for temporary and initial demonstration administrator credentials.

ALTER TABLE users
    ADD COLUMN username VARCHAR(80) NULL AFTER email,
    ADD COLUMN must_change_password BOOLEAN NOT NULL DEFAULT FALSE
        AFTER is_active,
    ADD UNIQUE KEY uq_users_username (username);
