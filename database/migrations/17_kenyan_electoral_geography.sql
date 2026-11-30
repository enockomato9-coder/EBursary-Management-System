-- Migration: 17_kenyan_electoral_geography.sql
-- Add official source codes and enforce the Kenya county/constituency/ward chain.
-- Existing geographic rows and their IDs are retained.

CREATE TABLE countries (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    country_code CHAR(2) NOT NULL UNIQUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO countries (name, country_code)
VALUES ('Kenya', 'KE');

ALTER TABLE counties
    ADD COLUMN country_id BIGINT UNSIGNED NULL AFTER id,
    ADD COLUMN official_code VARCHAR(10) NULL AFTER county_code,
    ADD COLUMN iso_code VARCHAR(10) NULL AFTER official_code,
    ADD COLUMN pcode VARCHAR(12) NULL AFTER iso_code,
    ADD UNIQUE KEY uq_counties_official_code (official_code),
    ADD UNIQUE KEY uq_counties_iso_code (iso_code),
    ADD UNIQUE KEY uq_counties_pcode (pcode),
    ADD KEY idx_counties_country (country_id);

UPDATE counties
SET country_id = (SELECT id FROM countries WHERE country_code = 'KE')
WHERE country_id IS NULL;

ALTER TABLE counties
    MODIFY country_id BIGINT UNSIGNED NOT NULL,
    ADD CONSTRAINT fk_counties_country
        FOREIGN KEY (country_id) REFERENCES countries(id)
        ON DELETE RESTRICT ON UPDATE CASCADE;

ALTER TABLE constituencies
    ADD COLUMN official_code VARCHAR(10) NULL AFTER county_id,
    ADD COLUMN pcode VARCHAR(12) NULL AFTER official_code,
    ADD UNIQUE KEY uq_constituencies_official_code (official_code),
    ADD UNIQUE KEY uq_constituencies_pcode (pcode);

ALTER TABLE wards
    ADD COLUMN county_id BIGINT UNSIGNED NULL AFTER id,
    ADD COLUMN official_code VARCHAR(10) NULL AFTER constituency_id,
    ADD UNIQUE KEY uq_wards_official_code (official_code),
    ADD UNIQUE KEY uq_wards_id_constituency_county
        (id, constituency_id, county_id),
    ADD KEY idx_wards_constituency_county (constituency_id, county_id);

UPDATE wards w
INNER JOIN constituencies c ON c.id = w.constituency_id
SET w.county_id = c.county_id
WHERE w.county_id IS NULL;

ALTER TABLE wards
    MODIFY county_id BIGINT UNSIGNED NOT NULL,
    ADD CONSTRAINT fk_wards_constituency_county
        FOREIGN KEY (constituency_id, county_id)
        REFERENCES constituencies(id, county_id)
        ON DELETE RESTRICT ON UPDATE CASCADE;

ALTER TABLE application_residences
    ADD KEY idx_residences_constituency_county
        (constituency_id, county_id),
    ADD KEY idx_residences_ward_lineage
        (ward_id, constituency_id, county_id),
    ADD CONSTRAINT fk_residences_constituency_county
        FOREIGN KEY (constituency_id, county_id)
        REFERENCES constituencies(id, county_id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    ADD CONSTRAINT fk_residences_ward_lineage
        FOREIGN KEY (ward_id, constituency_id, county_id)
        REFERENCES wards(id, constituency_id, county_id)
        ON DELETE RESTRICT ON UPDATE CASCADE;
