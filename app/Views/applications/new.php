<?php
declare(strict_types=1);

$sidebarLabel = 'Student workspace';
$sidebarRole = 'Student';
$sidebarShowAccount = true;
$sidebarItems = [
    ['label' => 'Overview', 'href' => '/dashboard', 'icon' => 'home'],
    ['label' => 'My Applications', 'href' => '/applications', 'icon' => 'applications'],
    ['label' => 'Bursary Programmes', 'href' => '/programmes', 'icon' => 'book'],
    ['label' => 'My Profile', 'href' => '/profile', 'icon' => 'user'],
];

$escape = static fn ($value): string => htmlspecialchars(
    (string) ($value ?? ''),
    ENT_QUOTES | ENT_SUBSTITUTE,
    'UTF-8'
);
$fieldValue = static fn (string $name): string => $escape($old[$name] ?? '');
$isSelected = static fn (string $name, string $value): string =>
    (string) ($old[$name] ?? '') === $value ? 'selected' : '';

$applicationId = (int) ($application['id'] ?? 0);
$currentStep = max(1, min(8, (int) ($progress['current_step'] ?? 1)));

$steps = [
    1 => ['title' => 'Personal Information', 'description' => 'Your identity and personal details'],
    2 => ['title' => 'Residential Information', 'description' => 'Where you currently live'],
    3 => ['title' => 'Family & Guardian', 'description' => 'Parent or guardian information'],
    4 => ['title' => 'Education Background', 'description' => 'Your previous education'],
    5 => ['title' => 'Institution & Course', 'description' => 'Your current studies'],
    6 => ['title' => 'Financial Information', 'description' => 'Your household financial circumstances'],
    7 => ['title' => 'Supporting Documents', 'description' => 'Documents required for verification'],
    8 => ['title' => 'Declaration', 'description' => 'Review and submit your application'],
];

$applicationNumber = $application['application_number'] ?? '';

$saveUrl = '/applications/draft';
$isCorrection = in_array($application['status'] ?? 'draft', ['incomplete', 'returned'], true);
$submissionUrl = $isCorrection ? '/applications/resubmit' : '/applications';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Complete Application | EBursary</title>

    <link rel="stylesheet" href="/assets/css/dashboard.css">

    <style>
        .application-workspace {
            max-width: 1150px;
            margin: 0 auto;
        }

        .application-intro {
            margin-bottom: 24px;
        }

        .application-intro p {
            color: var(--text-muted, #777);
        }

        .application-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            margin-top: 14px;
        }

        .application-meta span {
            padding: 7px 12px;
            border: 1px solid var(--border-color, #ddd);
            border-radius: 20px;
            font-size: 13px;
        }

        .application-progress {
            padding: 22px;
            margin-bottom: 22px;
        }

        .progress-heading {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 12px;
        }

        .progress-track {
            height: 8px;
            overflow: hidden;
            background: var(--border-color, #e5e5e5);
            border-radius: 20px;
        }

        .progress-fill {
            height: 100%;
            width: <?= (int) (($currentStep / 8) * 100) ?>%;
            background: var(--ebursary-primary, #c69a32);
            border-radius: 20px;
            transition: width .25s ease;
        }

        .application-layout {
            display: grid;
            grid-template-columns: 270px minmax(0, 1fr);
            gap: 22px;
            align-items: start;
        }

        .application-step-list {
            padding: 18px;
            position: sticky;
            top: 20px;
        }

        .application-step {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            padding: 13px 10px;
            border-radius: 9px;
            margin-bottom: 5px;
            color: inherit;
            text-decoration: none;
            cursor: pointer;
            border: 1px solid transparent;
        }

        .application-step:hover {
            background: var(--surface-hover, #f5f5f5);
        }

        .application-step.active {
            background: var(--surface-hover, #f5f5f5);
            border-color: var(--ebursary-primary, #c69a32);
        }

        .step-number {
            width: 29px;
            height: 29px;
            flex: 0 0 29px;
            display: grid;
            place-items: center;
            border-radius: 50%;
            border: 1px solid var(--border-color, #ccc);
            font-size: 13px;
        }

        .application-step.active .step-number {
            background: var(--ebursary-primary, #c69a32);
            color: #fff;
            border-color: var(--ebursary-primary, #c69a32);
        }

        .application-step.completed .step-number {
            background: #198754;
            color: white;
            border-color: #198754;
        }

        .step-text strong {
            display: block;
            font-size: 13px;
        }

        .step-text small {
            display: block;
            margin-top: 4px;
            color: var(--text-muted, #777);
            font-size: 11px;
        }

        .application-form-card {
            min-width: 0;
            padding: 26px;
        }

        .application-section {
            display: none;
        }

        .application-section.active {
            display: block;
        }

        .application-section > p {
            color: var(--text-muted, #777);
            margin-bottom: 24px;
        }

        .application-form-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 18px;
        }

        .application-field {
            min-width: 0;
        }

        .application-field.full {
            grid-column: 1 / -1;
        }

        .application-field label {
            display: block;
            margin-bottom: 7px;
            font-weight: 600;
            font-size: 14px;
        }

        .application-field input,
        .application-field select,
        .application-field textarea {
            width: 100%;
            padding: 11px 12px;
            border: 1px solid var(--border-color, #ccc);
            border-radius: 7px;
            background: var(--input-bg, #fff);
            color: var(--text-color, #222);
            font: inherit;
        }

        .application-field textarea {
            min-height: 105px;
            resize: vertical;
        }

        .application-field small {
            display: block;
            margin-top: 6px;
            color: var(--text-muted, #777);
        }

        .required-mark {
            color: #dc3545;
        }

        .application-actions {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
            border-top: 1px solid var(--border-color, #ddd);
            padding-top: 22px;
            margin-top: 28px;
        }

        .application-actions-right {
            display: flex;
            gap: 10px;
        }

        .application-notice {
            padding: 14px;
            border-radius: 8px;
            background: var(--surface-hover, #f5f5f5);
            margin-bottom: 20px;
            font-size: 13px;
        }

        .application-step[aria-current="step"] {
            outline: none;
        }

        .application-save-status {
            font-size: 13px;
            color: var(--text-muted, #777);
        }

        @media (max-width: 850px) {
            .application-layout {
                grid-template-columns: 1fr;
            }

            .application-step-list {
                position: static;
            }

            .application-step-list nav {
                display: grid;
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 560px) {
            .application-form-grid {
                grid-template-columns: 1fr;
            }

            .application-field.full {
                grid-column: auto;
            }

            .application-form-card {
                padding: 17px;
            }

            .application-step-list nav {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>

<div class="dashboard-layout">

    <?php require dirname(__DIR__) . '/components/sidebar.php'; ?>

    <main class="dashboard-main">

        <div class="application-workspace">

            <header class="dashboard-topbar application-intro">
                <div class="page-heading">
                    <h1>Bursary application</h1>
                    <p>
                        Complete each section carefully. You can save your
                        progress and continue later.
                    </p>

                    <div class="application-meta">
                        <span><?= $escape($period['programme_name'] ?? '') ?></span>
                        <span><?= $escape($period['period_name'] ?? '') ?></span>
                        <?php if ($applicationNumber !== ''): ?>
                            <span>Reference: <?= $escape($applicationNumber) ?></span>
                        <?php endif; ?>
                    </div>
                    <?php if ($isCorrection): ?>
                        <div class="application-notice" role="status">
                            Your application needs corrections. Review the comments in your application history, update the requested information or documents, then resubmit for review.
                        </div>
                    <?php endif; ?>
                </div>
            </header>

            <?php if (!empty($_GET['saved'])): ?>
                <div class="application-notice" role="status">
                    Your application progress has been saved.
                </div>
            <?php endif; ?>

            <?php if (!empty($errors)): ?>
                <div class="empty-state" role="alert">
                    <h2>Please check your application</h2>
                    <ul>
                        <?php foreach ($errors as $error): ?>
                            <li><?= $escape($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <section class="dashboard-card application-progress">
                <div class="progress-heading">
                    <strong>Application progress</strong>
                    <span id="progress-label">Step <?= $currentStep ?> of 8</span>
                </div>

                <div
                    class="progress-track"
                    role="progressbar"
                    aria-label="Application progress"
                    aria-valuemin="1"
                    aria-valuemax="8"
                    aria-valuenow="<?= $currentStep ?>"
                    id="progress-bar"
                >
                    <div class="progress-fill" id="progress-fill"></div>
                </div>
            </section>

            <div class="application-layout">

                <aside class="dashboard-card application-step-list">
                    <h2>Application sections</h2>

                    <nav aria-label="Application sections">
                        <?php foreach ($steps as $number => $step): ?>
                            <a
                                href="#step-<?= $number ?>"
                                class="application-step <?= $number === $currentStep ? 'active' : '' ?>"
                                data-step-link="<?= $number ?>"
                                <?= $number === $currentStep ? 'aria-current="step"' : '' ?>
                            >
                                <span class="step-number"><?= $number ?></span>

                                <span class="step-text">
                                    <strong><?= $escape($step['title']) ?></strong>
                                    <small><?= $escape($step['description']) ?></small>
                                </span>
                            </a>
                        <?php endforeach; ?>
                    </nav>
                </aside>

                <form
                    id="application-form"
                    action="<?= $saveUrl ?>"
                    method="POST"
                    enctype="multipart/form-data"
                    class="dashboard-card application-form-card"
                >

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= $escape($csrfToken) ?>"
                    >

                    <input
                        type="hidden"
                        name="application_id"
                        value="<?= $applicationId ?>"
                    >

                    <input
                        type="hidden"
                        name="current_step"
                        id="current_step"
                        value="<?= $currentStep ?>"
                    >

                    <?php foreach ($steps as $number => $step): ?>

                        <section
                            class="application-section <?= $number === $currentStep ? 'active' : '' ?>"
                            id="step-<?= $number ?>"
                            data-step="<?= $number ?>"
                        >

                            <h2><?= $escape($step['title']) ?></h2>
                            <p><?= $escape($step['description']) ?></p>

                            <?php if ($number === 1): ?>

                                <div class="application-notice">
                                    Enter your personal details exactly as
                                    they appear on your official documents.
                                </div>

                                <div class="application-form-grid">

                                    <div class="application-field">
                                        <label>Full name</label>
                                        <input type="text" value="<?= $escape($_SESSION['user_name'] ?? '') ?>" disabled>
                                        <small>Your account name. Contact the administrator if it needs correction.</small>
                                    </div>

                                    <div class="application-field">
                                        <label for="date_of_birth">Date of birth <span class="required-mark">*</span></label>
                                        <input type="date" id="date_of_birth" name="date_of_birth" value="<?= $fieldValue('date_of_birth') ?>" required>
                                    </div>

                                    <div class="application-field">
                                        <label for="gender">Gender <span class="required-mark">*</span></label>
                                        <select id="gender" name="gender" required>
                                            <option value="">Select</option>
                                            <option value="male" <?= $isSelected('gender', 'male') ?>>Male</option>
                                            <option value="female" <?= $isSelected('gender', 'female') ?>>Female</option>
                                            <option value="other" <?= $isSelected('gender', 'other') ?>>Other</option>
                                            <option value="prefer_not_to_say" <?= $isSelected('gender', 'prefer_not_to_say') ?>>Prefer not to say</option>
                                        </select>
                                    </div>

                                    <div class="application-field">
                                        <label for="national_id">National ID number</label>
                                        <input type="text" id="national_id" name="national_id" maxlength="30" value="<?= $fieldValue('national_id') ?>">
                                        <small>Leave blank if you do not have a national ID.</small>
                                    </div>

                                    <div class="application-field">
                                        <label for="disability_status">Do you have a disability?</label>
                                        <select id="disability_status" name="disability_status">
                                            <option value="no" <?= $isSelected('disability_status', 'no') ?>>No</option>
                                            <option value="yes" <?= $isSelected('disability_status', 'yes') ?>>Yes</option>
                                            <option value="prefer_not_to_say" <?= $isSelected('disability_status', 'prefer_not_to_say') ?>>Prefer not to say</option>
                                        </select>
                                    </div>

                                    <div class="application-field full">
                                        <label for="disability_details">Disability details, if applicable</label>
                                        <textarea id="disability_details" name="disability_details"><?= $fieldValue('disability_details') ?></textarea>
                                    </div>

                                </div>

                            <?php elseif ($number === 2): ?>

                                <div class="application-notice">
                                    Provide your current residential location.
                                    Your residence helps establish programme
                                    eligibility.
                                </div>

                                <div class="application-form-grid">

                                    <div class="application-field">
                                        <label for="county_id">County <span class="required-mark">*</span></label>
                                        <select id="county_id" name="county_id" required>
                                            <option value="">Select county</option>
                                            <?php foreach ($counties as $county): ?>
                                                <option value="<?= (int) $county['id'] ?>"<?= $isSelected('county_id', (string) $county['id']) ?>>
                                                    <?= $escape($county['name']) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>

                                    <div class="application-field">
                                        <label for="constituency_id">Electoral constituency <span class="required-mark">*</span></label>
                                        <select id="constituency_id" name="constituency_id" required>
                                            <option value="">Select constituency</option>
                                            <?php foreach ($constituencies as $constituency): ?>
                                                <option value="<?= (int) $constituency['id'] ?>" data-county-id="<?= (int) $constituency['county_id'] ?>"<?= $isSelected('constituency_id', (string) $constituency['id']) ?>>
                                                    <?= $escape($constituency['name']) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>

                                    <div class="application-field">
                                        <label for="ward_id">County Assembly ward <span class="required-mark">*</span></label>
                                        <select id="ward_id" name="ward_id" required>
                                            <option value="">Select ward</option>
                                            <?php foreach ($wards as $ward): ?>
                                                <option value="<?= (int) $ward['id'] ?>" data-constituency-id="<?= (int) $ward['constituency_id'] ?>"<?= $isSelected('ward_id', (string) $ward['id']) ?>>
                                                    <?= $escape($ward['name']) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>

                                    <div class="application-field">
                                        <label for="location_name">Location <span class="required-mark">*</span></label>
                                        <input type="text" id="location_name" name="location_name" value="<?= $fieldValue('location_name') ?>" required>
                                    </div>

                                    <div class="application-field">
                                        <label for="sub_location_name">Sub-location</label>
                                        <input type="text" id="sub_location_name" name="sub_location_name" value="<?= $fieldValue('sub_location_name') ?>">
                                    </div>

                                    <div class="application-field">
                                        <label for="village_or_estate">Village or estate</label>
                                        <input type="text" id="village_or_estate" name="village_or_estate" value="<?= $fieldValue('village_or_estate') ?>">
                                    </div>

                                    <div class="application-field full">
                                        <label for="physical_address">Physical address / directions</label>
                                        <textarea id="physical_address" name="physical_address"><?= $fieldValue('physical_address') ?></textarea>
                                    </div>

                                </div>

                            <?php elseif ($number === 3): ?>

                                <div class="application-notice">
                                    Every applicant must provide parent or
                                    guardian information, including adult
                                    university students.
                                </div>

                                <div class="application-form-grid">

                                    <div class="application-field">
                                        <label for="guardian_name">Guardian full name <span class="required-mark">*</span></label>
                                        <input type="text" id="guardian_name" name="guardian_name" value="<?= $fieldValue('guardian_name') ?>" required>
                                    </div>

                                    <div class="application-field">
                                        <label for="guardian_relationship">Relationship to applicant <span class="required-mark">*</span></label>
                                        <select id="guardian_relationship" name="guardian_relationship" required>
                                            <option value="">Select relationship</option>
                                            <option value="mother" <?= $isSelected('guardian_relationship', 'mother') ?>>Mother</option>
                                            <option value="father" <?= $isSelected('guardian_relationship', 'father') ?>>Father</option>
                                            <option value="guardian" <?= $isSelected('guardian_relationship', 'guardian') ?>>Guardian</option>
                                            <option value="grandparent" <?= $isSelected('guardian_relationship', 'grandparent') ?>>Grandparent</option>
                                            <option value="sibling" <?= $isSelected('guardian_relationship', 'sibling') ?>>Sibling</option>
                                            <option value="other" <?= $isSelected('guardian_relationship', 'other') ?>>Other</option>
                                        </select>
                                    </div>

                                    <div class="application-field">
                                        <label for="guardian_phone">Guardian phone <span class="required-mark">*</span></label>
                                        <input type="tel" id="guardian_phone" name="guardian_phone" value="<?= $fieldValue('guardian_phone') ?>" required>
                                    </div>

                                    <div class="application-field">
                                        <label for="guardian_alternative_phone">Alternative phone</label>
                                        <input type="tel" id="guardian_alternative_phone" name="guardian_alternative_phone" value="<?= $fieldValue('guardian_alternative_phone') ?>">
                                    </div>

                                    <div class="application-field">
                                        <label for="emergency_contact">Emergency contact number <span class="required-mark">*</span></label>
                                        <input type="tel" id="emergency_contact" name="emergency_contact" value="<?= $fieldValue('emergency_contact') ?>" required>
                                    </div>

                                    <div class="application-field">
                                        <label for="guardian_occupation">Guardian occupation</label>
                                        <input type="text" id="guardian_occupation" name="guardian_occupation" value="<?= $fieldValue('guardian_occupation') ?>">
                                    </div>

                                    <div class="application-field full">
                                        <label for="guardian_residence">Guardian residential location <span class="required-mark">*</span></label>
                                        <textarea id="guardian_residence" name="guardian_residence" required><?= $fieldValue('guardian_residence') ?></textarea>
                                    </div>

                                </div>

                            <?php elseif ($number === 4): ?>

                                <div class="application-form-grid">

                                    <div class="application-field">
                                        <label for="education_level">Education level <span class="required-mark">*</span></label>
                                        <select id="education_level" name="education_level" required>
                                            <option value="">Select education level</option>
                                            <option value="primary" <?= $isSelected('education_level', 'primary') ?>>Primary</option>
                                            <option value="junior_secondary" <?= $isSelected('education_level', 'junior_secondary') ?>>Junior Secondary</option>
                                            <option value="senior_secondary" <?= $isSelected('education_level', 'senior_secondary') ?>>Senior Secondary</option>
                                            <option value="high_school_844" <?= $isSelected('education_level', 'high_school_844') ?>>High School (8-4-4)</option>
                                            <option value="undergraduate" <?= $isSelected('education_level', 'undergraduate') ?>>Undergraduate University</option>
                                        </select>
                                    </div>

                                    <div class="application-field">
                                        <label for="previous_institution">Previous school / institution</label>
                                        <input type="text" id="previous_institution" name="previous_institution" value="<?= $fieldValue('previous_institution') ?>">
                                    </div>

                                    <div class="application-field">
                                        <label for="previous_class">Last class / grade completed</label>
                                        <input type="text" id="previous_class" name="previous_class" value="<?= $fieldValue('previous_class') ?>">
                                    </div>

                                    <div class="application-field">
                                        <label for="education_pathway">Education pathway</label>
                                        <input type="text" id="education_pathway" name="education_pathway" value="<?= $fieldValue('education_pathway') ?>">
                                    </div>

                                    <div class="application-field">
                                        <label for="kcse_index_number">KCSE index number, if applicable</label>
                                        <input type="text" id="kcse_index_number" name="kcse_index_number" value="<?= $fieldValue('kcse_index_number') ?>">
                                    </div>

                                    <div class="application-field">
                                        <label for="examination_year">Examination year, if applicable</label>
                                        <input type="number" id="examination_year" name="examination_year" min="1980" max="2100" value="<?= $fieldValue('examination_year') ?>">
                                    </div>

                                </div>

                            <?php elseif ($number === 5): ?>

                                <div class="application-form-grid">

                                    <div class="application-field full">
                                        <label for="institution_name">Current institution <span class="required-mark">*</span></label>
                                        <input type="text" id="institution_name" name="institution_name" value="<?= $fieldValue('institution_name') ?>" required>
                                    </div>

                                    <div class="application-field">
                                        <label for="admission_number">Admission / registration number</label>
                                        <input type="text" id="admission_number" name="admission_number" value="<?= $fieldValue('admission_number') ?>">
                                    </div>

                                    <div class="application-field">
                                        <label for="course">Course / programme</label>
                                        <input type="text" id="course" name="course" value="<?= $fieldValue('course') ?>">
                                    </div>

                                    <div class="application-field">
                                        <label for="faculty">Faculty / department</label>
                                        <input type="text" id="faculty" name="faculty" value="<?= $fieldValue('faculty') ?>">
                                    </div>

                                    <div class="application-field">
                                        <label for="class_or_grade">Current class / grade</label>
                                        <input type="text" id="class_or_grade" name="class_or_grade" value="<?= $fieldValue('class_or_grade') ?>">
                                    </div>

                                    <div class="application-field">
                                        <label for="year_of_study">Year of study</label>
                                        <input type="number" id="year_of_study" name="year_of_study" min="1" max="20" value="<?= $fieldValue('year_of_study') ?>">
                                    </div>

                                    <div class="application-field">
                                        <label for="expected_completion_year">Expected completion year</label>
                                        <input type="number" id="expected_completion_year" name="expected_completion_year" min="2026" max="2100" value="<?= $fieldValue('expected_completion_year') ?>">
                                    </div>

                                    <div class="application-field">
                                        <label for="requested_amount">Amount requested (KSh)</label>
                                        <input type="number" id="requested_amount" name="requested_amount" min="0.01" max="9999999999.99" step="0.01" value="<?= $fieldValue('requested_amount') ?>">
                                    </div>

                                </div>

                            <?php elseif ($number === 6): ?>

                                <div class="application-form-grid">

                                    <div class="application-field">
                                        <label for="household_size">Household size <span class="required-mark">*</span></label>
                                        <input type="number" id="household_size" name="household_size" min="1" value="<?= $fieldValue('household_size') ?>" required>
                                    </div>

                                    <div class="application-field">
                                        <label for="dependants_count">Number of dependants</label>
                                        <input type="number" id="dependants_count" name="dependants_count" min="0" value="<?= $fieldValue('dependants_count') ?>">
                                    </div>

                                    <div class="application-field">
                                        <label for="primary_income_source">Main household income source</label>
                                        <input type="text" id="primary_income_source" name="primary_income_source" value="<?= $fieldValue('primary_income_source') ?>">
                                    </div>

                                    <div class="application-field">
                                        <label for="parent_occupation">Parent / guardian occupation</label>
                                        <input type="text" id="parent_occupation" name="parent_occupation" value="<?= $fieldValue('parent_occupation') ?>">
                                    </div>

                                    <div class="application-field">
                                        <label for="household_income">Estimated monthly household income (KSh)</label>
                                        <input type="number" id="household_income" name="household_income" min="0" step="0.01" value="<?= $fieldValue('household_income') ?>">
                                    </div>

                                    <div class="application-field">
                                        <label for="other_assistance">Other financial assistance</label>
                                        <input type="text" id="other_assistance" name="other_assistance" value="<?= $fieldValue('other_assistance') ?>">
                                    </div>

                                    <div class="application-field full">
                                        <label for="financial_challenges">Explain your household's financial challenges <span class="required-mark">*</span></label>
                                        <textarea id="financial_challenges" name="financial_challenges" required><?= $fieldValue('financial_challenges') ?></textarea>
                                    </div>

                                </div>

                            <?php elseif ($number === 7): ?>

                                <div class="application-notice">
                                    Every applicant must provide a birth certificate.
                                    Additional documents may be required by the
                                    selected bursary programme.
                                </div>

                                <div class="application-form-grid">

                                    <div class="application-field full">
                                        <label for="birth_certificate">Birth certificate <span class="required-mark">*</span></label>
                                        <input
                                            type="file"
                                            id="birth_certificate"
                                            name="birth_certificate"
                                            accept=".pdf,.jpg,.jpeg,.png"
                                            <?= empty($uploadedDocuments['birth_certificate']) ? 'required' : '' ?>
                                        >
                                        <small>PDF, JPG or PNG. Maximum 5 MB.
                                            <?php if (!empty($uploadedDocuments['birth_certificate'])): ?>
                                                Current upload: <?= $escape($uploadedDocuments['birth_certificate']['original_filename']) ?>
                                            <?php endif; ?>
                                        </small>
                                    </div>

                                    <?php foreach ($requirements as $requirement): ?>
                                        <?php
                                        $formats = array_filter(array_map(
                                            static fn (string $format): string => strtolower(trim($format)),
                                            explode(',', (string) $requirement['allowed_formats'])
                                        ));

                                        $accept = implode(',', array_map(
                                            static fn (string $format): string => '.' . $format,
                                            $formats
                                        ));
                                        ?>

                                        <div class="application-field full">
                                            <label for="document-<?= (int) $requirement['id'] ?>">
                                                <?= $escape($requirement['document_name']) ?>
                                                <?= (bool) $requirement['is_mandatory'] ? '(required)' : '(optional)' ?>
                                            </label>

                                            <?php if (!empty($requirement['description'])): ?>
                                                <small><?= $escape($requirement['description']) ?></small>
                                            <?php endif; ?>

                                            <input
                                                type="file"
                                                id="document-<?= (int) $requirement['id'] ?>"
                                                name="documents[<?= (int) $requirement['id'] ?>]"
                                                accept="<?= $escape($accept) ?>"
                                                <?= (bool) $requirement['is_mandatory'] && empty($uploadedDocuments[(string) $requirement['id']]) ? 'required' : '' ?>
                                            >

                                            <small>
                                                Allowed formats:
                                                <?= $escape(implode(', ', $formats)) ?>.
                                                Maximum <?= (int) $requirement['max_size_mb'] ?> MB.
                                                <?php if (!empty($uploadedDocuments[(string) $requirement['id']])): ?>
                                                    Current upload: <?= $escape($uploadedDocuments[(string) $requirement['id']]['original_filename']) ?>
                                                <?php endif; ?>
                                            </small>
                                        </div>
                                    <?php endforeach; ?>

                                </div>

                            <?php elseif ($number === 8): ?>

                                <div class="application-notice">
                                    Please review the information you have
                                    entered. You will be able to submit after
                                    all sections have been saved and validated.
                                </div>

                                <div class="application-field full">
                                    <label>
                                        <input type="checkbox" name="declaration" value="1" <?= ($old['declaration'] ?? '') === '1' ? 'checked' : '' ?> required>
                                        I confirm that the information I have
                                        provided is true and accurate to the
                                        best of my knowledge.
                                    </label>
                                </div>

                                <p>
                                    Submitting an application is a formal
                                    declaration. False or misleading
                                    information may affect eligibility.
                                </p>

                            <?php endif; ?>

                        </section>

                    <?php endforeach; ?>

                    <div class="application-actions">

                        <span class="application-save-status" id="save-status">
                            Your draft is not automatically submitted.
                        </span>

                        <div class="application-actions-right">

                            <button
                                type="button"
                                class="btn btn-outline"
                                id="previous-step"
                            >
                                Previous
                            </button>

                            <button
                                type="submit"
                                class="btn btn-outline"
                                name="save_draft"
                                value="1"
                                id="save-draft"
                                formnovalidate
                            >
                                Save draft
                            </button>

                            <button
                                type="button"
                                class="btn btn-primary"
                                id="next-step"
                            >
                                Next
                            </button>

                            <button
                                type="submit"
                                class="btn btn-primary"
                                id="submit-application"
                                formaction="<?= $escape($submissionUrl) ?>"
                                formnovalidate
                                hidden
                            >
                                Submit application
                            </button>

                        </div>

                    </div>

                </form>

            </div>

        </div>

    </main>
</div>

<script>
(() => {
    const totalSteps = 8;
    let currentStep = <?= $currentStep ?>;

    const sections = document.querySelectorAll('.application-section');
    const links = document.querySelectorAll('[data-step-link]');
    const progressFill = document.getElementById('progress-fill');
    const progressLabel = document.getElementById('progress-label');
    const progressBar = document.getElementById('progress-bar');
    const currentStepInput = document.getElementById('current_step');
    const previousButton = document.getElementById('previous-step');
    const nextButton = document.getElementById('next-step');
    const submitButton = document.getElementById('submit-application');
    const form = document.getElementById('application-form');
    const countySelect = document.getElementById('county_id');
    const constituencySelect = document.getElementById('constituency_id');
    const wardSelect = document.getElementById('ward_id');

    function filterLocationOptions(select, parentAttribute, parentId) {
        Array.from(select.options).forEach((option, index) => {
            if (index > 0) {
                option.hidden = option.dataset[parentAttribute] !== parentId;
            }
        });
        if (select.selectedOptions[0]?.hidden) {
            select.value = '';
        }
    }

    countySelect.addEventListener('change', () => {
        constituencySelect.value = '';
        wardSelect.value = '';
        filterLocationOptions(constituencySelect, 'countyId', countySelect.value);
        filterLocationOptions(wardSelect, 'constituencyId', '');
    });
    constituencySelect.addEventListener('change', () => {
        wardSelect.value = '';
        filterLocationOptions(wardSelect, 'constituencyId', constituencySelect.value);
    });
    filterLocationOptions(constituencySelect, 'countyId', countySelect.value);
    filterLocationOptions(wardSelect, 'constituencyId', constituencySelect.value);

    function showStep(step) {
        currentStep = Math.max(1, Math.min(totalSteps, step));

        sections.forEach(section => {
            section.classList.toggle(
                'active',
                Number(section.dataset.step) === currentStep
            );
        });

        links.forEach(link => {
            const number = Number(link.dataset.stepLink);

            link.classList.toggle('active', number === currentStep);
            link.classList.toggle('completed', number < currentStep);

            if (number === currentStep) {
                link.setAttribute('aria-current', 'step');
            } else {
                link.removeAttribute('aria-current');
            }
        });

        const percentage = (currentStep / totalSteps) * 100;

        progressFill.style.width = percentage + '%';
        progressLabel.textContent = `Step ${currentStep} of ${totalSteps}`;
        progressBar.setAttribute('aria-valuenow', String(currentStep));
        currentStepInput.value = String(currentStep);

        previousButton.style.visibility =
            currentStep === 1 ? 'hidden' : 'visible';

        nextButton.textContent =
            currentStep === totalSteps ? 'Review complete' : 'Next';
        nextButton.hidden = currentStep === totalSteps;
        submitButton.hidden = currentStep !== totalSteps;

        document.getElementById('save-status').textContent =
            'Remember to save your draft before leaving.';

        history.replaceState(null, '', '#step-' + currentStep);
    }

    function validateCurrentStep() {
        const section = document.querySelector(
            `.application-section[data-step="${currentStep}"]`
        );

        const fields = section.querySelectorAll(
            'input:not([type="hidden"]):not([type="file"]), select, textarea'
        );

        for (const field of fields) {
            if (!field.checkValidity()) {
                field.reportValidity();
                field.focus();
                return false;
            }
        }

        return true;
    }

    nextButton.addEventListener('click', () => {
        if (!validateCurrentStep()) {
            return;
        }

        if (currentStep < totalSteps) {
            showStep(currentStep + 1);
        } else {
            document.getElementById('save-status').textContent =
                'Submit your completed application when you are ready.';
        }
    });

    previousButton.addEventListener('click', () => {
        showStep(currentStep - 1);
    });

    links.forEach(link => {
        link.addEventListener('click', event => {
            event.preventDefault();
            showStep(Number(link.dataset.stepLink));
        });
    });

    form.addEventListener('submit', event => {
        currentStepInput.value = String(currentStep);

        const isFinalSubmission = event.submitter?.id === 'submit-application';
        document.getElementById('save-status').textContent = isFinalSubmission
            ? 'Submitting your application...'
            : 'Saving your draft...';
    });

    showStep(currentStep);
})();
</script>

</body>
</html>
