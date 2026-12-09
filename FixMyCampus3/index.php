<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/auth.php';

// Staff and Admin must use their separate dashboard.
if (hasStaffAccess()) {
    header('Location: staff/index.php');
    exit;
}

$rooms = [];

// Main Building: rooms 1–999.
for ($number = 1; $number <= 999; $number++) {
    $rooms['main-' . $number] = 'Room ' . $number;
}

// Main Building: rooms 1000–1999.
for ($number = 1000; $number <= 1999; $number++) {
    $rooms['main-' . $number] = 'Room ' . $number;
}

// Prefab: PF1–PF9.
for ($i = 1; $i <= 9; $i++) {
    $rooms['prefab-PF' . $i] = 'PF' . $i;
}

$priorities = ['high', 'medium', 'low'];

$problems = [
    'No internet connection',
    "PC won't turn on",
    "Lamp isn't working",
    "Projector isn't working",
    'Other'
];

$error = '';
$notice = '';

// Handle student form actions.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (
            !isset($_SESSION['csrf_token']) ||
            !hash_equals(
                $_SESSION['csrf_token'],
                (string)($_POST['csrf_token'] ?? '')
            )
        ) {
            throw new RuntimeException(
                'Your session token expired. Please refresh and try again.'
            );
        }

        $action = postString('action');

        if (!in_array(
            $action,
            [
                'save_draft',
                'submit_report',
                'delete_draft',
                'delete_report'
            ],
            true
        )) {
            throw new RuntimeException('Unknown form action.');
        }

        // Delete a saved draft.
        if ($action === 'delete_draft') {
            $id = postString('draft_id');
            unset($_SESSION['drafts'][$id]);

            redirectTo('#my-drafts');
        }

        // Hide a report from the student's personal list.
        // The original report remains available to Staff and Admin.
        if ($action === 'delete_report') {
            $id = postString('report_id');

            unset($_SESSION['my_report_ids'][$id]);

            redirectTo('#my-reports');
        }

        $email = strtolower(postString('student_email'));

        if (!preg_match('/^[A-Z0-9._%+-]+@atu\.ie$/i', $email)) {
            throw new RuntimeException(
                'Enter a valid student email address ending in @atu.ie.'
            );
        }

        $room = postString('room_id');
        $priority = postString('priority');
        $problem = postString('problem');
        $description = postString('problem_details');
        $anonymous = isset($_POST['anonymous']);
        $photo = validPhoto(postString('photo_data'));
        $photoName = substr(postString('photo_name'), 0, 255);

        if ($room !== '' && !isset($rooms[$room])) {
            throw new RuntimeException('Please select a valid room.');
        }

        if (
            $priority !== '' &&
            !in_array($priority, $priorities, true)
        ) {
            throw new RuntimeException('Please select a valid priority.');
        }

        if (
            $problem !== '' &&
            !in_array($problem, $problems, true)
        ) {
            throw new RuntimeException('Please select a valid problem.');
        }

        if ($problem === 'Other' && $description === '') {
            throw new RuntimeException('Please describe the problem.');
        }

        $record = [
            'room' => $room,
            'room_name' => $rooms[$room] ?? '',
            'priority' => $priority,
            'problem' => $problem,
            'description' => $description,
            'email' => $email,
            'student_email' => strtolower(trim($email)),
            'anonymous' => $anonymous,
            'photo' => $photo,
            'photo_name' => $photoName,
        ];

        // Save or update a draft.
        if ($action === 'save_draft') {
            $submittedDraftId = postString('draft_id');

            $isExistingDraft = $submittedDraftId !== '' &&
                isset($_SESSION['drafts'][$submittedDraftId]);

            if ($isExistingDraft) {
                $draftId = $submittedDraftId;

                $createdAt = $_SESSION['drafts'][$draftId]['created_at']
                    ?? date('d M Y, H:i');
            } else {
                do {
                    $draftId = bin2hex(random_bytes(16));
                } while (isset($_SESSION['drafts'][$draftId]));

                $createdAt = date('d M Y, H:i');
            }

            $_SESSION['drafts'][$draftId] = [
                'id' => $draftId,
                'room' => $record['room'],
                'room_name' => $record['room_name'],
                'priority' => $record['priority'],
                'problem' => $record['problem'],
                'description' => $record['description'],
                'email' => $record['email'],
                'anonymous' => $record['anonymous'],
                'photo' => $record['photo'],
                'photo_name' => $record['photo_name'],
                'created_at' => $createdAt,
                'updated_at' => date('d M Y, H:i:s'),
            ];

            redirectTo('saved=draft#my-drafts');
        }

        // Validate required fields before submitting.
        if ($room === '' || $priority === '' || $problem === '') {
            throw new RuntimeException(
                'Please complete all required fields before submitting.'
            );
        }

        // Create the submitted report.
        $id = bin2hex(random_bytes(8));

        $_SESSION['reports'][$id] = $record + [
            'id' => $id,
            'date' => date('d M Y, H:i'),
            'status' => 'Reviewing',
        ];

        // Remember which reports belong to this browser session.
        if (!isset($_SESSION['my_report_ids'])) {
            $_SESSION['my_report_ids'] = [];
        }

        $_SESSION['my_report_ids'][$id] = true;

        // Remove the draft if this report was submitted from a draft.
        $draftId = postString('draft_id');

        if ($draftId !== '') {
            unset($_SESSION['drafts'][$draftId]);
        }

        redirectTo('submitted=1#issue-form');

    } catch (RuntimeException $e) {
        $error = $e->getMessage();
    }
}

// Success messages.
if (isset($_GET['saved'])) {
    $notice = 'Your draft has been saved. You can find it in My Drafts in Settings.';
}

if (isset($_GET['submitted'])) {
    $notice = 'Your report has been submitted successfully.';
}

// Load a draft for editing.
$editingDraft = null;
$editId = (string)($_GET['edit'] ?? '');

if ($editId !== '' && isset($_SESSION['drafts'][$editId])) {
    $editingDraft = $_SESSION['drafts'][$editId];
}

$formData = $editingDraft ?? [
    'room' => '',
    'priority' => '',
    'problem' => '',
    'description' => '',
    'email' => '',
    'anonymous' => true,
    'photo' => '',
    'photo_name' => '',
];

// Prepare drafts.
$drafts = array_values($_SESSION['drafts'] ?? []);

usort($drafts, static fn($a, $b) =>
    strcmp($b['updated_at'], $a['updated_at'])
);

// Prepare all reports.
$reports = array_values($_SESSION['reports'] ?? []);

usort($reports, static fn($a, $b) =>
    strcmp($b['date'], $a['date'])
);

// Prepare reports belonging to this student's browser session.
$myReportIds = $_SESSION['my_report_ids'] ?? [];

$myReports = array_values(array_filter(
    $_SESSION['reports'] ?? [],
    static fn(array $report, string $id): bool =>
        isset($myReportIds[$id]),
    ARRAY_FILTER_USE_BOTH
));

usort($myReports, static fn(array $a, array $b): int =>
    strcmp($b['date'], $a['date'])
);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#ed7926">
    <title>Fix My Campus | ATU Galway City</title>
    <link rel="stylesheet" href="css/style.css">
</head>

<body data-username="student">

<main class="container">

    <!-- Header -->
    <header class="header">

        <div class="header-top">

            <a class="brand" href="index.php" aria-label="Fix My Campus home">
                Fix My Campus
            </a>

            <div class="menu-wrap">

                <button
                    class="menu-toggle"
                    id="menu-toggle"
                    type="button"
                    aria-label="Open navigation menu"
                    aria-expanded="false"
                    aria-controls="main-menu"
                >
                    <span></span>
                    <span></span>
                    <span></span>
                </button>

                <nav class="dropdown-menu" id="main-menu" hidden>

                    <button
                        type="button"
                        class="menu-action"
                        data-open-modal="settings-modal"
                    >
                        <span class="menu-icon">⚙</span>
                        Settings
                    </button>

                    <button
                        type="button"
                        class="menu-action"
                        data-open-modal="drafts-modal"
                    >
                        <span class="menu-icon">▤</span>
                        My Drafts
                    </button>

                    <button
                        type="button"
                        class="menu-action"
                        data-open-modal="reports-modal"
                    >
                        <span class="menu-icon">▣</span>
                        My Reports
                    </button>

                    <a href="staff/login.php">
                        <span class="menu-icon">⇥</span>
                        Staff Log In
                    </a>

                </nav>

            </div>

        </div>

        <p class="eyebrow">ATU Galway City · Dublin Road</p>
        <p class="header-subtitle">Campus Issue Reporting System</p>

    </header>

    <!-- Messages -->
    <?php if ($error !== ''): ?>
        <div class="message error" role="alert">
            <?= h($error) ?>
        </div>
    <?php endif; ?>

    <?php if ($notice !== ''): ?>
        <div class="message success" role="status">
            <?= h($notice) ?>
        </div>
    <?php endif; ?>

    <!-- Student report form -->
    <section class="card" id="report-form-card">

        <h2><?= $editingDraft ? 'Edit your draft' : 'Report an issue' ?></h2>

        <p class="subtitle">
            Tell us what needs attention. Fields marked * are required to submit.
        </p>

        <form
            id="issue-form"
            method="post"
            action="index.php"
            novalidate
        >

            <input
                type="hidden"
                name="csrf_token"
                value="<?= h($_SESSION['csrf_token']) ?>"
            >

            <input
                type="hidden"
                name="draft_id"
                value="<?= h($editingDraft['id'] ?? '') ?>"
            >

            <input
                type="hidden"
                name="photo_data"
                id="photo-data"
                value="<?= h($formData['photo'] ?? '') ?>"
            >

            <input
                type="hidden"
                name="photo_name"
                id="photo-name"
                value="<?= h($formData['photo_name'] ?? '') ?>"
            >

            <div class="field">
                <label for="student-email">ATU student email *</label>

                <input
                    type="email"
                    id="student-email"
                    name="student_email"
                    required
                    pattern="[A-Za-z0-9._%+-]+@atu\.ie"
                    placeholder="ID@atu.ie"
                    value="<?= h($formData['email']) ?>"
                >
            </div>
            <div class="room-selection-box">
                <div class="field">
                    <label for="room-group">Select Building *</label>

                    <select id="room-group" required>
                        <option value="">Choose a building</option>
                        <option value="main">Main Building</option>
                        <option value="prefab">Prefab</option>
                    </select>
                </div>
            
                <input
                    type="hidden"
                    name="room_id"
                    id="room-id"
                    value="<?= h($formData['room'] ?? '') ?>"
                >

                <div id="main-room-selection" hidden>
                    <div class="field">
                        <label for="room-hundreds">Hundreds</label>

                        <select id="room-hundreds">
                            <option value="0">0</option>
                            <?php for ($i = 1; $i <= 9; $i++): ?>
                                <option value="<?= $i * 100 ?>">
                                    <?= $i * 100 ?>
                                </option>
                            <?php endfor; ?>
                        </select>
                    </div>

                    <div class="field">
                        <label for="room-tens">Tens</label>

                        <select id="room-tens">
                            <?php for ($i = 0; $i <= 9; $i++): ?>
                                <option value="<?= $i * 10 ?>">
                                    <?= $i * 10 ?>
                                </option>
                            <?php endfor; ?>
                        </select>
                    </div>

                    <div class="field">
                        <label for="room-units">Units</label>

                        <select id="room-units">
                            <?php for ($i = 0; $i <= 9; $i++): ?>
                                <option value="<?= $i ?>">
                                    <?= $i ?>
                                </option>
                            <?php endfor; ?>
                        </select>
                    </div>

                    <div class="field">
                        <label>
                            <input type="checkbox" id="room-1000">
                            Add 1000 to room number
                        </label>
                    </div>

                    <p id="selected-room-preview" aria-live="polite">
                        Select a room number.
                    </p>
                </div>

                <div id="prefab-room-selection" hidden>
                    <div class="field">
                        <label for="prefab-room">Select Prefab Room *</label>

                        <select id="prefab-room">
                            <option value="">Choose a room</option>

                            <?php for ($i = 1; $i <= 9; $i++): ?>
                                <option value="PF<?= $i ?>">PF<?= $i ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                </div>
            </div>    

            <div class="field">
                <label for="priority">Issue priority *</label>

                <select id="priority" name="priority" required>
                    <option value="">Choose priority</option>

                    <?php foreach ($priorities as $p): ?>
                        <option
                            value="<?= h($p) ?>"
                            <?= $formData['priority'] === $p ? 'selected' : '' ?>
                        >
                            <?= ucfirst($p) ?>
                        </option>
                    <?php endforeach; ?>

                </select>
            </div>

            <div class="field">
                <label for="problemSelect">Select a problem *</label>

                <select id="problemSelect" name="problem" required>
                    <option value="">Choose a problem...</option>

                    <?php foreach ($problems as $p): ?>
                        <option
                            value="<?= h($p) ?>"
                            <?= $formData['problem'] === $p ? 'selected' : '' ?>
                        >
                            <?= $p === 'Other' ? 'Other problem' : h($p) ?>
                        </option>
                    <?php endforeach; ?>

                </select>
            </div>

            <div
                class="field"
                id="otherProblem"
                <?= $formData['problem'] === 'Other' ? '' : 'hidden' ?>
            >
                <label for="problemDetails">Describe the problem *</label>

                <textarea
                    id="problemDetails"
                    name="problem_details"
                    rows="4"
                    maxlength="2000"
                    placeholder="Please describe what happened..."
                ><?= h($formData['description']) ?></textarea>
            </div>

            <div class="field">

                <label class="checkbox-label">
                    <input
                        type="checkbox"
                        id="anonymous"
                        name="anonymous"
                        value="1"
                        <?= !empty($formData['anonymous']) ? 'checked' : '' ?>
                    >

                    <span>Submit anonymously</span>
                </label>

                <p class="privacy-note">
                    Your email address will not be visible to staff, but may be accessed by the site administration.
                </p>

            </div>

            <div class="field">

                <label for="photoInput">Attach a photo (optional)</label>

                <div class="upload-box">

                    <input
                        type="file"
                        id="photoInput"
                        accept="image/jpeg,image/png,image/gif,image/webp"
                    >

                    <div id="photoPreview">

                        <?php if (!empty($formData['photo'])): ?>

                            <div class="preview-container">

                                <div class="preview-filebar">

                                    <span class="preview-filename">
                                        <?= h($formData['photo_name'] ?? 'Attached photo') ?>
                                    </span>

                                    <button
                                        type="button"
                                        class="remove-photo"
                                        id="remove-photo"
                                        aria-label="Remove photo"
                                    >×</button>

                                </div>

                                <div class="preview-image-frame">
                                    <img
                                        src="<?= h($formData['photo']) ?>"
                                        alt="Selected problem photo"
                                    >
                                </div>

                            </div>

                        <?php endif; ?>

                    </div>

                    <p class="upload-caption">
                        Choose a photo of the problem (maximum 2 MB)
                    </p>

                </div>

            </div>

            <div class="button-stack">

                <button
                    type="submit"
                    name="action"
                    value="submit_report"
                    class="submit-btn"
                >
                    Submit report
                </button>

                <button
                    type="submit"
                    name="action"
                    value="save_draft"
                    class="secondary-btn"
                >
                    Save as Draft
                </button>

                <?php if ($editingDraft): ?>
                    <a class="text-link" href="index.php">
                        Cancel editing
                    </a>
                <?php endif; ?>

            </div>

            <p class="form-note">
                Your drafts are saved in My Drafts in Settings.
            </p>

        </form>

    </section>

    <!-- My Drafts modal -->
    <div class="modal-layer" id="drafts-modal" hidden>

        <div class="modal-backdrop" data-close-modal></div>

        <section
            class="card modal-card"
            role="dialog"
            aria-modal="true"
            aria-labelledby="drafts-title"
        >

            <button
                type="button"
                class="modal-close"
                aria-label="Close My Drafts"
                data-close-modal
            >×</button>

            <h2 id="drafts-title">My Drafts</h2>

            <p class="subtitle">
                Continue editing a report you have not submitted yet.
            </p>

            <?php if (!$drafts): ?>

                <p class="empty-state">
                    You don't have any saved drafts yet.
                </p>

            <?php else: ?>

                <ul class="report-list">

                    <?php foreach ($drafts as $draft): ?>

                        <li class="report-item">

                            <h3>
                                <?= h($draft['problem'] ?: 'Untitled draft') ?>
                            </h3>

                            <p>
                                <?= h($draft['room_name'] ?: 'Room not selected') ?>
                                · Updated <?= h($draft['updated_at']) ?>
                            </p>

                            <p class="draft-reference">
                                Draft ID: <?= h(substr($draft['id'], 0, 8)) ?>
                            </p>

                            <div class="inline-actions">

                                <a
                                    class="small-btn"
                                    href="index.php?edit=<?= rawurlencode($draft['id']) ?>#report-form-card"
                                >Edit draft</a>

                                <form
                                    method="post"
                                    action="index.php"
                                    onsubmit="return confirm('Delete this draft?');"
                                >

                                    <input
                                        type="hidden"
                                        name="csrf_token"
                                        value="<?= h($_SESSION['csrf_token']) ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="action"
                                        value="delete_draft"
                                    >

                                    <input
                                        type="hidden"
                                        name="draft_id"
                                        value="<?= h($draft['id']) ?>"
                                    >

                                    <button
                                        class="small-btn danger-btn"
                                        type="submit"
                                    >Delete</button>

                                </form>

                            </div>

                        </li>

                    <?php endforeach; ?>

                </ul>

            <?php endif; ?>

        </section>

    </div>

    <!-- My Reports modal -->
    <div class="modal-layer" id="reports-modal" hidden>

        <div class="modal-backdrop" data-close-modal></div>

        <section
            class="card modal-card"
            role="dialog"
            aria-modal="true"
            aria-labelledby="reports-title"
            style="position:relative;"
        >

            <button
                type="button"
                class="modal-close"
                aria-label="Close My Reports"
                data-close-modal
            >×</button>

            <h2 id="reports-title">My Reports</h2>

            <p class="subtitle">
                View your submitted reports and track their progress.
            </p>

            <p class="draft-reference">
                Note: Deleting a report removes it only from your personal list.
                Staff can still view and manage the original report.
            </p>

            <?php if (!$myReports): ?>

                <p class="empty-state">
                    You haven't submitted any reports yet.
                </p>

            <?php else: ?>

                <div
                    class="my-reports-sort-wrap"
                    style="position:absolute; top:55px; right:10px; z-index:20;"
                >

                    <button
                        type="button"
                        class="sort-toggle"
                        id="my-reports-sort-toggle"
                        aria-label="Sort my reports"
                        aria-expanded="false"
                        aria-controls="my-reports-sort-menu"
                        style="width:42px; height:42px; background:#f3eee6; color:#5b5147; border:1px solid #d8cfc2; border-radius:10px; cursor:pointer;"
                    >
                        <svg
                            width="20"
                            height="20"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2"
                        >
                            <path d="M4 6h16M7 12h10M10 18h4"/>
                        </svg>
                    </button>

                    <div
                        class="dropdown-menu sort-dropdown"
                        id="my-reports-sort-menu"
                        hidden
                    >

                        <p class="sort-menu-title">Sort My Reports</p>

                        <button
                            type="button"
                            class="menu-action"
                            data-my-report-sort="date-desc"
                        >
                            Date Submitted — Newest first
                        </button>

                        <button
                            type="button"
                            class="menu-action"
                            data-my-report-sort="date-asc"
                        >
                            Date Submitted — Oldest first
                        </button>

                        <div class="my-report-status-wrap">

                            <button
                                type="button"
                                class="menu-action my-report-status-toggle"
                                id="my-report-status-toggle"
                                aria-expanded="false"
                                aria-controls="my-report-status-options"
                            >
                                Status <span id="my-report-status-arrow">⌄</span>
                            </button>

                            <div
                                id="my-report-status-options"
                                class="my-report-status-options"
                                hidden
                            >
                                <button type="button" data-my-report-status="all">
                                    All statuses
                                </button>

                                <button type="button" data-my-report-status="Reviewing">
                                    Reviewing
                                </button>

                                <button type="button" data-my-report-status="Commencing Work">
                                    Commencing Work
                                </button>

                                <button type="button" data-my-report-status="Repaired">
                                    Repaired
                                </button>
                            </div>

                        </div>

                        <button
                            type="button"
                            class="menu-action"
                            data-my-report-sort="location"
                        >
                            Location
                        </button>

                    </div>

                </div>

                <ul class="report-list" id="my-reports-list">

                    <?php foreach ($myReports as $report): ?>

                        <?php
                        $reportDate = strtotime((string)($report['date'] ?? '')) ?: 0;
                        $reportStatus = (string)($report['status'] ?? 'Reviewing');
                        $reportLocation = (string)($report['room_name'] ?? $report['room'] ?? 'Not specified');
                        ?>

                        <li
                            class="report-item"
                            data-date="<?= $reportDate ?>"
                            data-status="<?= h($reportStatus) ?>"
                            data-location="<?= h($reportLocation) ?>"
                        >

                            <div class="report-heading">

                                <h3>
                                    <?= h($report['problem'] ?? 'Report') ?>
                                </h3>

                                <span class="report-status">
                                    <?= h($reportStatus) ?>
                                </span>

                            </div>

                            <p>
                                <?= h($report['room_name'] ?? '') ?>
                                · Submitted <?= h($report['date'] ?? '') ?>
                            </p>

                            <div class="inline-actions report-actions">

                                <button
                                    type="button"
                                    class="small-btn"
                                    data-open-modal="report-details-<?= h($report['id']) ?>"
                                >View</button>

                                <form method="post" action="index.php">

                                    <input
                                        type="hidden"
                                        name="csrf_token"
                                        value="<?= h($_SESSION['csrf_token']) ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="action"
                                        value="delete_report"
                                    >

                                    <input
                                        type="hidden"
                                        name="report_id"
                                        value="<?= h($report['id']) ?>"
                                    >

                                    <button
                                        class="small-btn danger-btn"
                                        type="submit"
                                        onclick="return confirm('Delete this report?');"
                                    >Delete</button>

                                </form>

                            </div>

                        </li>

                    <?php endforeach; ?>

                </ul>

            <?php endif; ?>

        </section>

    </div>

    <!-- Individual report details modals -->
    <?php foreach ($myReports as $report): ?>

        <div
            class="modal-layer"
            id="report-details-<?= h($report['id']) ?>"
            hidden
        >

            <div class="modal-backdrop" data-close-modal></div>

            <section
                class="card modal-card"
                role="dialog"
                aria-modal="true"
            >

                <button
                    type="button"
                    class="modal-close"
                    aria-label="Close report"
                    data-close-modal
                >×</button>

                <h2>
                    <?= h($report['problem'] ?? 'Report details') ?>
                </h2>

                <p>
                    <strong>Room:</strong>
                    <?= h($report['room_name'] ?? '') ?>
                </p>

                <p>
                    <strong>Date:</strong>
                    <?= h($report['date'] ?? '') ?>
                </p>

                <p>
                    <strong>Priority:</strong>
                    <?= h($report['priority'] ?? '') ?>
                </p>

                <p>
                    <strong>Status:</strong>
                    <span class="report-status">
                        <?= h($report['status'] ?? 'Reviewing') ?>
                    </span>
                </p>

                <p><strong>Description:</strong></p>

                <p>
                    <?= nl2br(h($report['description'] ?? 'No description provided.')) ?>
                </p>

                <?php if (!empty($report['photo'])): ?>

                    <p><strong>Attached photo:</strong></p>

                    <img
                        src="<?= h($report['photo']) ?>"
                        alt="Attached report photo"
                        style="max-width:100%; border-radius:10px;"
                    >

                <?php endif; ?>

            </section>

        </div>

    <?php endforeach; ?>

    <!-- Settings modal -->
    <div class="modal-layer" id="settings-modal" hidden>

        <div class="modal-backdrop" data-close-modal></div>

        <section
            class="card modal-card"
            role="dialog"
            aria-modal="true"
            aria-labelledby="settings-title"
        >

            <button
                type="button"
                class="modal-close"
                aria-label="Close Settings"
                data-close-modal
            >×</button>

            <h2 id="settings-title">Settings</h2>

            <div class="field">

                <label for="appearance-setting">Appearance</label>

                <select id="appearance-setting">
                    <option value="warm">Warm light (default)</option>
                    <option value="plain">Plain light</option>
                    <option value="dark">Dark</option>
                </select>

            </div>

            <div class="settings-divider"></div>

            <h3>Customise Status Colours</h3>

            <div class="status-colours-dropdown">

                <button
                    type="button"
                    class="status-colours-toggle"
                    id="status-colours-toggle"
                    aria-expanded="false"
                    aria-controls="status-colours-options"
                >
                    <span>Status Colours</span>
                    <span id="status-colours-arrow">⌄</span>
                </button>

                <div
                    class="status-colours-options"
                    id="status-colours-options"
                    hidden
                >

                    <div class="status-colour-option">
                        <label for="reviewing-colour">Reviewing</label>
                        <input
                            type="color"
                            id="reviewing-colour"
                            value="#64748b"
                        >
                    </div>

                    <div class="status-colour-option">
                        <label for="working-colour">Commencing Work</label>
                        <input
                            type="color"
                            id="working-colour"
                            value="#d97706"
                        >
                    </div>

                    <div class="status-colour-option">
                        <label for="repaired-colour">Repaired</label>
                        <input
                            type="color"
                            id="repaired-colour"
                            value="#15803d"
                        >
                    </div>

                </div>

            </div>

        </section>

    </div>

    <footer class="footer">
        Fix My Campus · ATU Galway City
    </footer>

</main>

<script src="js/script.js"></script>
</body>
</html>
