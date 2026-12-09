<?php
declare(strict_types=1);

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../functions.php';
require_once __DIR__ . '/../auth.php';

requireStaffAccess();

$allowedStatuses = ['Reviewing', 'Commencing Work', 'Repaired'];
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = (string)($_POST['csrf_token'] ?? '');

    if (!isset($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
        http_response_code(403);
        exit('Invalid security token. Please return and try again.');
    }

    $action = (string)($_POST['action'] ?? '');

    if (($_POST['action'] ?? '') === 'add_note') {
    // Check CSRF token
    if (
        !hash_equals(
            $_SESSION['csrf_token'] ?? '',
            (string)($_POST['csrf_token'] ?? '')
        )
    ) {
        die('Invalid security token.');
    }

    $reportId = (string)($_POST['report_id'] ?? '');
    $noteText = trim((string)($_POST['note_text'] ?? ''));

    if (!isset($_SESSION['reports'][$reportId])) {
        die('Report not found.');
    }

    if ($noteText === '') {
        header('Location: index.php?note_error=empty');
        exit;
    }

    if (strlen($noteText) > 5000) {
        header('Location: index.php?note_error=long');
        exit;
    }

    // Get the current staff username when available
    $author = $_SESSION['staff_username']
        ?? $_SESSION['username']
        ?? 'Staff member';

    if (!isset($_SESSION['reports'][$reportId]['notes'])) {
        $_SESSION['reports'][$reportId]['notes'] = [];
    }

    $_SESSION['reports'][$reportId]['notes'][] = [
        'text' => $noteText,
        'author' => $author,
        'date' => date('Y-m-d H:i:s')
    ];

    header('Location: index.php?note_added=1');
    exit;
}

    if ($action === 'update_report') {
        $reportId = (string)($_POST['report_id'] ?? '');
        $newStatus = (string)($_POST['status'] ?? '');
        $scheduledDate = trim((string)($_POST['scheduledDate'] ?? ''));

        if (!isset($_SESSION['reports'][$reportId])) {
            $error = 'The selected report could not be found.';
        } elseif (!in_array($newStatus, $allowedStatuses, true)) {
            $error = 'Please select a valid report status.';
        } elseif ($scheduledDate !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $scheduledDate)) {
            $error = 'Please select a valid scheduled date.';
        } elseif (
            $scheduledDate !== '' &&
            !checkdate(
                (int)substr($scheduledDate, 5, 2),
                (int)substr($scheduledDate, 8, 2),
                (int)substr($scheduledDate, 0, 4)
            )
        ) {
            $error = 'The scheduled date is not valid.';
        } else {
            $_SESSION['reports'][$reportId]['status'] = $newStatus;

            if ($scheduledDate === '') {
                unset($_SESSION['reports'][$reportId]['scheduledDate']);
            } else {
                $_SESSION['reports'][$reportId]['scheduledDate'] = $scheduledDate;
            }

            header('Location: index.php?updated=1');
            exit;
        }
    }

    if ($error !== '') {
        $_SESSION['staff_error'] = $error;
        header('Location: index.php');
        exit;
    }
}

if (isset($_SESSION['staff_error'])) {
    $error = (string)$_SESSION['staff_error'];
    unset($_SESSION['staff_error']);
}

$notice = isset($_GET['updated']) ? 'Report details have been updated successfully.' : '';
$reports = $_SESSION['reports'] ?? [];
$isAdminUser = isAdmin();

$pendingCount = 0;
$ongoingCount = 0;
$completedCount = 0;
$calendarReports = [];

foreach ($reports as $report) {
    $status = (string)($report['status'] ?? 'Reviewing');

    if ($status === 'Reviewing') {
        $pendingCount++;
    } elseif ($status === 'Commencing Work') {
        $ongoingCount++;
    } elseif ($status === 'Repaired') {
        $completedCount++;
    }

    $scheduledDate = (string)($report['scheduledDate'] ?? '');

    if (
        $scheduledDate !== '' &&
        preg_match('/^\d{4}-\d{2}-\d{2}$/', $scheduledDate) &&
        checkdate(
            (int)substr($scheduledDate, 5, 2),
            (int)substr($scheduledDate, 8, 2),
            (int)substr($scheduledDate, 0, 4)
        )
    ) {
        $calendarReports[] = [
            'date' => $scheduledDate,
            'title' => (string)($report['problem'] ?? 'Campus issue'),
            'room' => (string)($report['room_name'] ?? $report['room'] ?? 'Room not specified'),
            'status' => $status,
        ];
    }
}

$calendarJson = json_encode(
    $calendarReports,
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT
);

if ($calendarJson === false) {
    $calendarJson = '[]';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#ed7926">
    <title>Staff Dashboard | Fix My Campus</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body data-username="<?= h((string)($_SESSION['staff_username'] ?? 'staff')) ?>">
<main class="container">

    <header class="header compact-header">
        <div class="header-top">
            <div class="header-text">
                <a class="brand" href="../index.php" aria-label="Fix My Campus home">Fix My Campus</a>
                <p class="eyebrow">ATU Galway City · Dublin Road</p>
                <p class="header-subtitle">Staff Dashboard</p>
            </div>

            <div class="menu-wrap staff-menu-wrap">
                <button class="menu-toggle" id="menu-toggle" type="button"
                    aria-label="Open navigation menu" aria-expanded="false" aria-controls="main-menu">
                    <span></span><span></span><span></span>
                </button>

                <nav class="dropdown-menu" id="main-menu" hidden>
                    <button type="button" class="menu-action" data-open-modal="settings-modal">
                        <span class="menu-icon">⚙</span> Settings
                    </button>

                    <form method="post" action="logout.php" class="menu-logout-form">
                        <input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>">
                        <button type="submit"><span class="menu-icon">↪</span> Log Out</button>
                    </form>
                </nav>
            </div>
        </div>
    </header>

    <section class="card">
        <h2>Staff Dashboard</h2>
        <p class="subtitle">
            Welcome, <?= h((string)($_SESSION['staff_username'] ?? 'Staff')) ?>.
            Your role: <?= $isAdminUser ? 'Admin' : 'Staff' ?>
        </p>

        <?php if ($error !== ''): ?>
            <div class="message error" role="alert"><?= h($error) ?></div>
        <?php endif; ?>

        <?php if ($notice !== ''): ?>
            <div class="message success" role="status"><?= h($notice) ?></div>
        <?php endif; ?>

        <div class="dashboard-counts">
            <div class="dashboard-count count-pending">
                <span class="dashboard-count-number"><?= $pendingCount ?></span>
                <span class="dashboard-count-label">Pending</span>
                <span class="dashboard-count-description">Reviewing</span>
            </div>
            <div class="dashboard-count count-ongoing">
                <span class="dashboard-count-number"><?= $ongoingCount ?></span>
                <span class="dashboard-count-label">Ongoing</span>
                <span class="dashboard-count-description">Commencing Work</span>
            </div>
            <div class="dashboard-count count-completed">
                <span class="dashboard-count-number"><?= $completedCount ?></span>
                <span class="dashboard-count-label">Completed</span>
                <span class="dashboard-count-description">Repaired</span>
            </div>
        </div>
        <p class="dashboard-total">Total reports: <strong><?= count($reports) ?></strong></p>
    </section>

    <div class="calendar-toggle-row">
        <button type="button" class="calendar-toggle-button" id="calendar-toggle-button"
            aria-expanded="false" aria-controls="upcoming-jobs-card">
            <span aria-hidden="true">📅</span>
            <span id="calendar-toggle-label">Show Upcoming Jobs Calendar</span>
        </button>
    </div>

    <section class="card upcoming-jobs-card" id="upcoming-jobs-card" hidden>
        <div class="calendar-heading">
            <div>
                <h2>Upcoming Jobs</h2>
                <p class="subtitle">Scheduled campus maintenance and repair work.</p>
            </div>
            <div class="calendar-navigation">
                <button type="button" class="calendar-nav-btn" id="calendar-prev" aria-label="Previous month">‹</button>
                <span id="calendar-month-label" class="calendar-month-label"></span>
                <button type="button" class="calendar-nav-btn" id="calendar-next" aria-label="Next month">›</button>
            </div>
        </div>

        <div class="upcoming-calendar" id="upcoming-calendar" data-reports="<?= h($calendarJson) ?>">
            <div class="calendar-weekdays">
                <span>Mon</span><span>Tue</span><span>Wed</span><span>Thu</span>
                <span>Fri</span><span>Sat</span><span>Sun</span>
            </div>
            <div class="calendar-days" id="calendar-days"></div>
        </div>

        <div class="calendar-legend">
            <span class="calendar-legend-dot"></span> Scheduled job
        </div>
        <div class="calendar-events" id="calendar-events">
            <p class="empty-state">Select a date with a scheduled job to see its details.</p>
        </div>
    </section>

    <section class="card" id="submitted-reports-section">
        <div class="staff-reports-heading">
            <div>
                <h2>Submitted Reports</h2>
                <p class="subtitle">Review reports, open their details and schedule repair work.</p>
            </div>
        </div>

        <div class="staff-sort-toolbar">
            <div class="staff-sort-wrap">
                <button type="button" class="staff-sort-toggle" id="staff-sort-toggle"
                    aria-label="Sort reports" aria-expanded="false" aria-controls="staff-sort-menu">
                    <svg viewBox="0 0 24 24" width="20" height="20" fill="none"
                        stroke="currentColor" stroke-width="2" stroke-linecap="round"
                        stroke-linejoin="round" aria-hidden="true">
                        <path d="M4 6h16M7 12h10M10 18h4"/>
                    </svg>
                    Sort / Filter
                </button>

                <div class="staff-sort-menu" id="staff-sort-menu" hidden>
                    <p class="staff-sort-menu-title">Sort Reports</p>

                    <button type="button" class="staff-sort-option" data-staff-sort="date-desc">
                        Date Submitted — Newest first
                    </button>
                    <button type="button" class="staff-sort-option" data-staff-sort="date-asc">
                        Date Submitted — Oldest first
                    </button>
                    <button type="button" class="staff-sort-option" data-staff-sort="priority">
                        Priority — High to Low
                    </button>
                    <button type="button" class="staff-sort-option" data-staff-sort="location">
                        Location
                    </button>

                    <button type="button" class="staff-sort-option staff-status-toggle" id="staff-status-toggle"
                        aria-expanded="false" aria-controls="staff-status-options">
                        Status <span class="staff-status-arrow">⌄</span>
                    </button>

                    <div class="staff-status-options" id="staff-status-options" hidden>
                        <button type="button" class="staff-status-option active" data-status-filter="all">
                            All statuses
                        </button>
                        <button type="button" class="staff-status-option" data-status-filter="Reviewing">
                            Reviewing
                        </button>
                        <button type="button" class="staff-status-option" data-status-filter="Commencing Work">
                            Commencing Work
                        </button>
                        <button type="button" class="staff-status-option" data-status-filter="Repaired">
                            Repaired
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <?php if (empty($reports)): ?>
            <p class="empty-state">No reports have been submitted yet.</p>
        <?php else: ?>
            <div class="staff-report-grid" id="staff-report-grid">
                <?php foreach ($reports as $reportKey => $report): ?>
                    <?php
                    $reportId = (string)$reportKey;
                    $anonymous = !empty($report['anonymous']);
                    $status = (string)($report['status'] ?? 'Reviewing');
                    $dateTimestamp = strtotime((string)($report['date'] ?? '')) ?: 0;
                    $location = (string)($report['room_name'] ?? $report['room'] ?? 'Not specified');
                    $scheduledDate = (string)($report['scheduledDate'] ?? '');
                    $problem = (string)($report['problem'] ?? 'Campus issue');
                    $priority = strtolower((string)($report['priority'] ?? ''));
                    $priorityOrder = ['high' => 3, 'medium' => 2, 'low' => 1];
                    $priorityValue = $priorityOrder[$priority] ?? 0;
                    $modalId = 'staff-report-details-' . $reportId;
                    ?>

                    <article class="card staff-report-card"
                        data-date="<?= $dateTimestamp ?>"
                        data-status="<?= h($status) ?>"
                        data-location="<?= h($location) ?>"
                        data-priority="<?= $priorityValue ?>">
                        <h3><?= h($problem) ?></h3>

                        <p><strong>Room:</strong> <?= h($location) ?></p>
                        <p><strong>Priority:</strong> <?= h((string)($report['priority'] ?? 'Not specified')) ?></p>
                        <p><strong>Date submitted:</strong> <?= h((string)($report['date'] ?? 'Not specified')) ?></p>
                        <p><strong>Current status:</strong> <span class="report-status"><?= h($status) ?></span></p>

                        <p class="scheduled-date-display">
                            <strong>Scheduled work:</strong>
                            <?php if ($scheduledDate !== '' && strtotime($scheduledDate) !== false): ?>
                                <?= h(date('d M Y', strtotime($scheduledDate))) ?>
                            <?php else: ?>
                                Not scheduled
                            <?php endif; ?>
                        </p>

                        <button type="button" class="small-btn report-details-button" data-open-modal="<?= h($modalId) ?>">
                            Report Details
                        </button>

                        <form method="post" action="index.php" class="staff-update-form">
                            <input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>">
                            <input type="hidden" name="action" value="update_report">
                            <input type="hidden" name="report_id" value="<?= h($reportId) ?>">

                            <div class="field">
                                <label for="status-<?= h($reportId) ?>">Update status</label>
                                <select id="status-<?= h($reportId) ?>" name="status">
                                    <?php foreach ($allowedStatuses as $option): ?>
                                        <option value="<?= h($option) ?>" <?= $status === $option ? 'selected' : '' ?>>
                                            <?= h($option) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="field">
                                <label for="scheduled-<?= h($reportId) ?>">Schedule work date</label>
                                <input type="date" id="scheduled-<?= h($reportId) ?>"
                                    name="scheduledDate" value="<?= h($scheduledDate) ?>">
                            </div>
                            <button type="submit" class="submit-btn">Save Changes</button>
                        </form>
                    </article>

                    <div class="modal-layer" id="<?= h($modalId) ?>" hidden>
                        <div class="modal-backdrop" data-close-modal></div>
                        <section class="card modal-card report-details-card" role="dialog"
                            aria-modal="true" aria-labelledby="staff-details-title-<?= h($reportId) ?>">
                            <button type="button" class="modal-close" aria-label="Close report details" data-close-modal>×</button>
                            <h2 id="staff-details-title-<?= h($reportId) ?>"><?= h($problem) ?></h2>
                            <p><strong>Room:</strong> <?= h($location) ?></p>
                            <p><strong>Priority:</strong> <?= h((string)($report['priority'] ?? 'Not specified')) ?></p>
                            <p><strong>Status:</strong> <span class="report-status"><?= h($status) ?></span></p>
                            <p><strong>Date submitted:</strong> <?= h((string)($report['date'] ?? 'Not specified')) ?></p>
                            <p><strong>Scheduled work:</strong>
                                <?php if ($scheduledDate !== '' && strtotime($scheduledDate) !== false): ?>
                                    <?= h(date('d M Y', strtotime($scheduledDate))) ?>
                                <?php else: ?>
                                    Not scheduled
                                <?php endif; ?>
                            </p>
                            <p><strong>Description:</strong></p>
                            <p><?= nl2br(h((string)($report['description'] ?? 'No description provided.'))) ?></p>
                            <p><strong>Student email:</strong>
                                <?php if ($isAdminUser): ?>
                                    <?= h((string)($report['email'] ?? 'Not provided')) ?>
                                    <?php if ($anonymous): ?><span>(Anonymous submission)</span><?php endif; ?>
                                <?php elseif ($anonymous): ?>
                                    <span>Anonymous — email hidden from staff</span>
                                <?php else: ?>
                                    <?= h((string)($report['email'] ?? 'Not provided')) ?>
                                <?php endif; ?>
                            </p>
                            <?php if (!empty($report['photo'])): ?>
                                <p><strong>Attached photo:</strong></p>
                                <img class="report-details-photo" src="<?= h((string)$report['photo']) ?>" alt="Attached report photo">
                            <?php endif; ?>

                            <!-- Staff Notes -->
                            <div class="staff-notes-section">
                                <h3>Staff Notes</h3>

                                <?php $reportNotes = $report['notes'] ?? []; ?>

                                <?php if (!empty($reportNotes)): ?>
                                    <div class="staff-notes-list">
                                        <?php foreach ($reportNotes as $note): ?>
                                            <div class="staff-note">
                                                <p class="staff-note-text">
                                                    <?= h($note['text'] ?? '') ?>
                                                </p>

                                                <div class="staff-note-meta">
                                                    <span>
                                                        <?= h($note['author'] ?? 'Staff member') ?>
                                                    </span>
                                                    <span>
                                                        <?= h($note['date'] ?? '') ?>
                                                    </span>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php else: ?>
                                    <p class="no-staff-notes">No notes have been added yet.</p>
                                <?php endif; ?>

                                <form method="POST" action="index.php" class="staff-note-form">
                                    <input type="hidden" name="action" value="add_note">

                                    <input
                                        type="hidden"
                                        name="csrf_token"
                                        value="<?= h($_SESSION['csrf_token']) ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="report_id"
                                        value="<?= h((string)$reportId) ?>"
                                    >

                                    <label for="note-text-<?= h((string)$reportId) ?>">
                                        Add a technical note
                                    </label>

                                    <textarea
                                        id="note-text-<?= h((string)$reportId) ?>"
                                        name="note_text"
                                        rows="4"
                                        maxlength="5000"
                                        placeholder="Record technical details, diagnosis or repair actions..."
                                        required
                                    ></textarea>

                                    <button type="submit" class="add-note-button">
                                        Add Note
                                    </button>
                                </form>
                            </div>
                                                    </section>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <div class="modal-layer" id="settings-modal" hidden>
        <div class="modal-backdrop" data-close-modal></div>
        <section class="card modal-card" role="dialog" aria-modal="true" aria-labelledby="settings-title">
            <button type="button" class="modal-close" aria-label="Close Settings" data-close-modal>×</button>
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
                <button type="button" class="status-colours-toggle" id="status-colours-toggle"
                    aria-expanded="false" aria-controls="status-colours-options">
                    <span>Status Colours</span><span id="status-colours-arrow">⌄</span>
                </button>
                <div class="status-colours-options" id="status-colours-options" hidden>
                    <div class="status-colour-option">
                        <label for="reviewing-colour">Reviewing</label>
                        <input type="color" id="reviewing-colour" value="#64748b">
                    </div>
                    <div class="status-colour-option">
                        <label for="working-colour">Commencing Work</label>
                        <input type="color" id="working-colour" value="#d97706">
                    </div>
                    <div class="status-colour-option">
                        <label for="repaired-colour">Repaired</label>
                        <input type="color" id="repaired-colour" value="#15803d">
                    </div>
                </div>
            </div>
        </section>
    </div>

    <footer class="footer">Fix My Campus · ATU Galway City</footer>
</main>
<script src="../js/script.js"></script>
</body>
</html>
