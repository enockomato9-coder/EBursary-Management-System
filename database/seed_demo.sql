-- FICTIONAL DEMONSTRATION DATA ONLY.
-- No real personal information is included. Seed users are inactive and cannot authenticate.

START TRANSACTION;

INSERT INTO counties (name, county_code) VALUES
    ('Nairobi City', '047'),
    ('Kiambu', '022')
ON DUPLICATE KEY UPDATE county_code = VALUES(county_code);

SET @nairobi_county_id = (SELECT id FROM counties WHERE name = 'Nairobi City');
SET @kiambu_county_id = (SELECT id FROM counties WHERE name = 'Kiambu');

INSERT INTO constituencies (county_id, name) VALUES
    (@nairobi_county_id, 'Westlands'),
    (@kiambu_county_id, 'Ruiru')
ON DUPLICATE KEY UPDATE county_id = VALUES(county_id);

SET @westlands_constituency_id = (
    SELECT id FROM constituencies WHERE county_id = @nairobi_county_id AND name = 'Westlands'
);
SET @ruiru_constituency_id = (
    SELECT id FROM constituencies WHERE county_id = @kiambu_county_id AND name = 'Ruiru'
);

INSERT INTO wards (constituency_id, name) VALUES
    (@westlands_constituency_id, 'Parklands/Highridge'),
    (@ruiru_constituency_id, 'Gitothua')
ON DUPLICATE KEY UPDATE constituency_id = VALUES(constituency_id);

SET @parklands_ward_id = (
    SELECT id FROM wards WHERE constituency_id = @westlands_constituency_id AND name = 'Parklands/Highridge'
);
SET @gitothua_ward_id = (
    SELECT id FROM wards WHERE constituency_id = @ruiru_constituency_id AND name = 'Gitothua'
);

INSERT INTO users (full_name, email, password_hash, role, is_active) VALUES
    ('Fictional Demo Student One', 'student.one@example.test', '!disabled-demo-seed-account!', 'student', FALSE),
    ('Fictional Demo Student Two', 'student.two@example.test', '!disabled-demo-seed-account!', 'student', FALSE),
    ('Fictional Demo Student Three', 'student.three@example.test', '!disabled-demo-seed-account!', 'student', FALSE),
    ('Fictional Demo Reviewer One', 'reviewer.one@example.test', '!disabled-demo-seed-account!', 'reviewer', FALSE),
    ('Fictional Demo Reviewer Two', 'reviewer.two@example.test', '!disabled-demo-seed-account!', 'reviewer', FALSE),
    ('Fictional Demo Administrator', 'administrator@example.test', '!disabled-demo-seed-account!', 'administrator', FALSE),
    ('Fictional Demo System Administrator', 'system-admin@example.test', '!disabled-demo-seed-account!', 'system_admin', FALSE)
ON DUPLICATE KEY UPDATE
    full_name = VALUES(full_name),
    role = VALUES(role),
    is_active = FALSE;

SET @student_one_id = (SELECT id FROM users WHERE email = 'student.one@example.test');
SET @student_two_id = (SELECT id FROM users WHERE email = 'student.two@example.test');
SET @student_three_id = (SELECT id FROM users WHERE email = 'student.three@example.test');
SET @reviewer_one_id = (SELECT id FROM users WHERE email = 'reviewer.one@example.test');
SET @reviewer_two_id = (SELECT id FROM users WHERE email = 'reviewer.two@example.test');
SET @administrator_id = (SELECT id FROM users WHERE email = 'administrator@example.test');
SET @system_admin_id = (SELECT id FROM users WHERE email = 'system-admin@example.test');

INSERT INTO student_profiles (
    user_id, admission_number, institution_name, course, study_level,
    year_of_study, county_id, constituency_id, ward_id
) VALUES
    (@student_one_id, 'DEMO-ADM-2026-001', 'Fictional Demo University', 'Information Systems', 'Undergraduate', 2, @nairobi_county_id, @westlands_constituency_id, @parklands_ward_id),
    (@student_two_id, 'DEMO-ADM-2026-002', 'Fictional Demo Technical College', 'Business Information Technology', 'Diploma', 1, @nairobi_county_id, @westlands_constituency_id, @parklands_ward_id),
    (@student_three_id, 'DEMO-ADM-2026-003', 'Fictional Demo University', 'Education Studies', 'Undergraduate', 3, @kiambu_county_id, @ruiru_constituency_id, @gitothua_ward_id)
ON DUPLICATE KEY UPDATE
    admission_number = VALUES(admission_number),
    institution_name = VALUES(institution_name),
    course = VALUES(course),
    study_level = VALUES(study_level),
    year_of_study = VALUES(year_of_study),
    county_id = VALUES(county_id),
    constituency_id = VALUES(constituency_id),
    ward_id = VALUES(ward_id);

INSERT INTO bursary_programmes (
    name, programme_type, description, county_id, constituency_id,
    eligibility_criteria, is_active, created_by
) VALUES
    (
        'DEMO Nairobi County Higher Education Bursary 2026/27',
        'county',
        'Fictional county bursary programme for academic demonstration and testing.',
        @nairobi_county_id,
        NULL,
        'Fictional criteria: resident student with demonstrated financial need.',
        TRUE,
        @system_admin_id
    ),
    (
        'DEMO Ruiru NG-CDF Education Bursary 2026/27',
        'ng_cdf',
        'Fictional constituency bursary programme for academic demonstration and testing.',
        NULL,
        @ruiru_constituency_id,
        'Fictional criteria: student resident in the constituency and enrolled at an institution.',
        TRUE,
        @system_admin_id
    )
ON DUPLICATE KEY UPDATE
    description = VALUES(description),
    county_id = VALUES(county_id),
    constituency_id = VALUES(constituency_id),
    eligibility_criteria = VALUES(eligibility_criteria),
    is_active = TRUE;

SET @county_programme_id = (
    SELECT id FROM bursary_programmes
    WHERE programme_type = 'county' AND name = 'DEMO Nairobi County Higher Education Bursary 2026/27'
);
SET @cdf_programme_id = (
    SELECT id FROM bursary_programmes
    WHERE programme_type = 'ng_cdf' AND name = 'DEMO Ruiru NG-CDF Education Bursary 2026/27'
);

INSERT INTO application_periods (programme_id, period_name, opening_date, closing_date) VALUES
    (@county_programme_id, 'DEMO 2026/27 Round One', '2026-11-01', '2026-12-15'),
    (@county_programme_id, 'DEMO 2027/28 Upcoming Round', '2027-01-15', '2027-02-28'),
    (@cdf_programme_id, 'DEMO 2026/27 Constituency Window', '2026-11-10', '2026-12-20')
ON DUPLICATE KEY UPDATE
    opening_date = VALUES(opening_date),
    closing_date = VALUES(closing_date);

SET @county_period_id = (
    SELECT id FROM application_periods
    WHERE programme_id = @county_programme_id AND period_name = 'DEMO 2026/27 Round One'
);
SET @cdf_period_id = (
    SELECT id FROM application_periods
    WHERE programme_id = @cdf_programme_id AND period_name = 'DEMO 2026/27 Constituency Window'
);

INSERT INTO programme_workflow_stages (
    programme_id, stage_key, stage_name, stage_order, assigned_role
) VALUES
    (@county_programme_id, 'ward_check', 'Ward Residency Verification', 1, 'reviewer'),
    (@county_programme_id, 'county_committee', 'County Bursary Committee Decision', 2, 'administrator'),
    (@cdf_programme_id, 'constituency_check', 'Constituency Residency Verification', 1, 'reviewer'),
    (@cdf_programme_id, 'cdf_committee', 'NG-CDF Committee Decision', 2, 'administrator')
ON DUPLICATE KEY UPDATE
    stage_name = VALUES(stage_name),
    stage_order = VALUES(stage_order),
    assigned_role = VALUES(assigned_role);

SET @county_stage_one_id = (
    SELECT id FROM programme_workflow_stages
    WHERE programme_id = @county_programme_id AND stage_key = 'ward_check'
);
SET @county_stage_two_id = (
    SELECT id FROM programme_workflow_stages
    WHERE programme_id = @county_programme_id AND stage_key = 'county_committee'
);
SET @cdf_stage_one_id = (
    SELECT id FROM programme_workflow_stages
    WHERE programme_id = @cdf_programme_id AND stage_key = 'constituency_check'
);
SET @cdf_stage_two_id = (
    SELECT id FROM programme_workflow_stages
    WHERE programme_id = @cdf_programme_id AND stage_key = 'cdf_committee'
);

INSERT INTO programme_required_documents (
    programme_id, document_name, description, is_mandatory, allowed_formats, max_size_mb
) VALUES
    (@county_programme_id, 'DEMO Admission Confirmation', 'Fictional requirement metadata; no file is included.', TRUE, 'pdf,jpg,jpeg,png', 5),
    (@county_programme_id, 'DEMO Fee Statement', 'Fictional requirement metadata; no file is included.', TRUE, 'pdf,jpg,jpeg,png', 5),
    (@cdf_programme_id, 'DEMO School Identification', 'Fictional requirement metadata; no file is included.', TRUE, 'pdf,jpg,jpeg,png', 5)
ON DUPLICATE KEY UPDATE
    description = VALUES(description),
    is_mandatory = VALUES(is_mandatory),
    allowed_formats = VALUES(allowed_formats),
    max_size_mb = VALUES(max_size_mb);

INSERT INTO workflow_stage_assignments (workflow_stage_id, reviewer_id, assigned_by, is_active) VALUES
    (@county_stage_one_id, @reviewer_one_id, @system_admin_id, TRUE),
    (@county_stage_two_id, @administrator_id, @system_admin_id, TRUE),
    (@cdf_stage_one_id, @reviewer_two_id, @system_admin_id, TRUE),
    (@cdf_stage_two_id, @administrator_id, @system_admin_id, TRUE)
ON DUPLICATE KEY UPDATE
    assigned_by = VALUES(assigned_by),
    is_active = TRUE;

INSERT INTO applications (
    student_id, period_id, application_number, requested_amount, allocated_amount,
    status, submission_date
) VALUES
    (@student_one_id, @county_period_id, 'DEMO-APP-2026-0001', 25000.00, NULL, 'submitted', '2026-11-12 09:00:00'),
    (@student_two_id, @county_period_id, 'DEMO-APP-2026-0002', 40000.00, NULL, 'under_review', '2026-11-14 10:30:00'),
    (@student_three_id, @cdf_period_id, 'DEMO-APP-2026-0003', 30000.00, 20000.00, 'approved', '2026-11-08 14:15:00')
ON DUPLICATE KEY UPDATE
    requested_amount = VALUES(requested_amount),
    allocated_amount = VALUES(allocated_amount),
    status = VALUES(status),
    submission_date = VALUES(submission_date);

SET @application_one_id = (SELECT id FROM applications WHERE application_number = 'DEMO-APP-2026-0001');
SET @application_two_id = (SELECT id FROM applications WHERE application_number = 'DEMO-APP-2026-0002');
SET @application_three_id = (SELECT id FROM applications WHERE application_number = 'DEMO-APP-2026-0003');

INSERT INTO application_status_history (
    application_id, previous_status, new_status, changed_by, remarks, changed_at
)
SELECT @application_one_id, NULL, 'submitted', @student_one_id, 'Fictional demo submission.', '2026-11-12 09:00:00'
WHERE NOT EXISTS (
    SELECT 1 FROM application_status_history
    WHERE application_id = @application_one_id AND new_status = 'submitted' AND changed_at = '2026-11-12 09:00:00'
);

INSERT INTO application_status_history (
    application_id, previous_status, new_status, changed_by, remarks, changed_at
)
SELECT @application_two_id, NULL, 'submitted', @student_two_id, 'Fictional demo submission.', '2026-11-14 10:30:00'
WHERE NOT EXISTS (
    SELECT 1 FROM application_status_history
    WHERE application_id = @application_two_id AND new_status = 'submitted' AND changed_at = '2026-11-14 10:30:00'
);

INSERT INTO application_status_history (
    application_id, previous_status, new_status, changed_by, remarks, changed_at
)
SELECT @application_two_id, 'submitted', 'under_review', @reviewer_one_id, 'Fictional demo review started.', '2026-11-16 11:00:00'
WHERE NOT EXISTS (
    SELECT 1 FROM application_status_history
    WHERE application_id = @application_two_id AND new_status = 'under_review' AND changed_at = '2026-11-16 11:00:00'
);

INSERT INTO application_status_history (
    application_id, previous_status, new_status, changed_by, remarks, changed_at
)
SELECT @application_three_id, NULL, 'submitted', @student_three_id, 'Fictional demo submission.', '2026-11-09 08:45:00'
WHERE NOT EXISTS (
    SELECT 1 FROM application_status_history
    WHERE application_id = @application_three_id AND new_status = 'submitted' AND changed_at = '2026-11-09 08:45:00'
);

INSERT INTO application_status_history (
    application_id, previous_status, new_status, changed_by, remarks, changed_at
)
SELECT @application_three_id, 'submitted', 'approved', @administrator_id, 'Fictional demo committee decision.', '2026-11-19 15:00:00'
WHERE NOT EXISTS (
    SELECT 1 FROM application_status_history
    WHERE application_id = @application_three_id AND new_status = 'approved' AND changed_at = '2026-11-19 15:00:00'
);

INSERT INTO application_reviews (
    application_id, reviewer_id, workflow_stage_id, decision, comments, reviewed_at
)
SELECT @application_two_id, @reviewer_one_id, @county_stage_one_id, 'pending', NULL, NULL
WHERE NOT EXISTS (
    SELECT 1 FROM application_reviews
    WHERE application_id = @application_two_id
      AND reviewer_id = @reviewer_one_id
      AND workflow_stage_id = @county_stage_one_id
      AND decision = 'pending'
);

INSERT INTO application_reviews (
    application_id, reviewer_id, workflow_stage_id, decision, comments, reviewed_at
)
SELECT @application_three_id, @administrator_id, @cdf_stage_two_id, 'approved',
       'Fictional demo approval; allocation shown for workflow testing.',
       '2026-11-19 15:00:00'
WHERE NOT EXISTS (
    SELECT 1 FROM application_reviews
    WHERE application_id = @application_three_id
      AND reviewer_id = @administrator_id
      AND workflow_stage_id = @cdf_stage_two_id
      AND decision = 'approved'
);

INSERT INTO audit_logs (user_id, action, entity_type, entity_id, details)
SELECT @system_admin_id, 'demo.seeded', 'bursary_programme', @county_programme_id,
       'Fictional demonstration seed record.'
WHERE NOT EXISTS (
    SELECT 1 FROM audit_logs
    WHERE user_id = @system_admin_id
      AND action = 'demo.seeded'
      AND entity_type = 'bursary_programme'
      AND entity_id = @county_programme_id
      AND details = 'Fictional demonstration seed record.'
);

COMMIT;
