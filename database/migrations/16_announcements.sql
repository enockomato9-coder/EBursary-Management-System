-- Migration: 16_announcements.sql
-- Persistent system announcements with role-targeted publication metadata.

CREATE TABLE system_announcements (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    body TEXT NOT NULL,
    audience ENUM(
        'all',
        'student',
        'reviewer',
        'administrator',
        'system_admin'
    ) NOT NULL,
    created_by BIGINT UNSIGNED NULL,
    published_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_announcement_author
        FOREIGN KEY (created_by) REFERENCES users(id)
        ON DELETE SET NULL ON UPDATE CASCADE,
    KEY idx_announcement_published (published_at, id),
    KEY idx_announcement_audience (audience, published_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
