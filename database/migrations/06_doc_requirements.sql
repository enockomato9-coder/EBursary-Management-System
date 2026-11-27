
-- Migration: 06_doc_requirements.sql

CREATE TABLE programme_required_documents (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    programme_id BIGINT UNSIGNED NOT NULL,
    document_name VARCHAR(150) NOT NULL,
    description TEXT,
    is_mandatory BOOLEAN NOT NULL DEFAULT TRUE,
    allowed_formats VARCHAR(100) NOT NULL DEFAULT 'pdf,jpg,jpeg,png',
    max_size_mb SMALLINT UNSIGNED NOT NULL DEFAULT 5,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (programme_id)
        REFERENCES bursary_programmes(id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,

    UNIQUE (programme_id, document_name),
    CONSTRAINT chk_document_max_size CHECK (max_size_mb > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

ALTER TABLE application_documents
    ADD COLUMN requirement_id BIGINT UNSIGNED NULL AFTER application_id,
    ADD CONSTRAINT fk_document_requirement
        FOREIGN KEY (requirement_id)
        REFERENCES programme_required_documents(id)
        ON DELETE SET NULL
        ON UPDATE CASCADE,
    ADD INDEX idx_document_requirement (requirement_id);
