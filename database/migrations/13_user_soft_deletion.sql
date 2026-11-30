-- Migration: 13_user_soft_deletion.sql
-- The account-management controller and authentication paths filter this field.

ALTER TABLE users
    ADD COLUMN deleted_at TIMESTAMP NULL DEFAULT NULL AFTER updated_at,
    ADD KEY idx_users_deleted_active (deleted_at, is_active, role);
