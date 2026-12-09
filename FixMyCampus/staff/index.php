<?php
declare(strict_types=1);

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../functions.php';
require_once __DIR__ . '/../auth.php';

// Only logged-in Staff and Admin can access this page.
requireStaffAccess();

// Handle report status updates.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = (string)($_POST['csrf_token'] ?? '');

    if (
        !isset($_SESSION['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $token)
    ) {
        http_response_code(403);
        exit('Invalid security token. Please return and try again.');
    }

    $action = (string)($_POST['action'] ?? '');

    if ($action === 'update_status') {
        $reportId = (string)($_POST['report_id'] ?? '');
        $newStatus = (string)($_POST['status'] ?? '');

        $allowedStatuses = [
            'Reviewing',
            'Commencing Work',
            'Repaired',
        ];

        if (
            isset($_SESSION['reports'][$reportId]) &&
            in_array($newStatus, $allowedStatuses, true)
        ) {
            $_SESSION['reports'][$reportId]['status'] = $newStatus;
        }
    }

    header('Location: index.php');
    exit;
}

$reports = $_SESSION['reports'] ?? [];
$isAdminUser = isAdmin();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#ed7926">
    <title>Staff Reports | Fix My Campus</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>

<main class="container">

    <header class="header compact-header">
        <div class="header-top">

            <div class="header-text">

                <a class="brand" href="../index.php" aria-label="Fix My Campus home">
                    Fix My Campus
                </a>

                <p class="eyebrow">ATU Galway City · Dublin Road</p>

                <p class="header-subtitle">Staff Reports</p>

            </div>

            <div class="menu-wrap" style="display: flex; flex-direction: column; align-items: center; gap: 8px; position: relative; flex-shrink: 0;">

                <!-- Hamburger -->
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

                <!-- Navigation menu -->
                <nav class="dropdown-menu" id="main-menu" hidden>

                    <button
                        type="button"
                        class="menu-action"
                        data-open-modal="settings-modal"
                    >
                        <span class="menu-icon">⚙</span>
                        Settings
                    </button>

                    <form method="post" action="logout.php" class="menu-logout-form">
                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= h($_SESSION['csrf_token']) ?>"
                        >
                        <button type="submit">
                            <span class="menu-icon">↪</span>
                            Log Out
                        </button>
                    </form>

                </nav>

                <!-- Sort button -->
                <div class="sort-wrap" style="position: relative; width: 42px; height: 42px;">

                    <button
                        type="button"
                        class="sort-toggle"
                        id="sort-toggle"
                        aria-label="Sort reports"
                        aria-expanded="false"
                        aria-controls="sort-menu"
                        style="width: 42px; height: 42px; background: #f3eee6; color: #5b5147; border: 1px solid #d8cfc2; border-radius: 10px;"
                    >
                        <svg
                            viewBox="0 0 24 24"
                            width="22"
                            height="22"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                        >
                            <path d="M4 6h16M7 12h10M10 18h4"/>
                        </svg>
                    </button>

                    <!-- Sort menu -->
                    <div class="dropdown-menu sort-dropdown" id="sort-menu" hidden>

                        <p class="sort-menu-title">Sort Reports</p>

                        <button type="button" class="menu-action" data-sort="date-desc">
                            Date Submitted — Newest first
                        </button>

                        <button type="button" class="menu-action" data-sort="date-asc">
                            Date Submitted — Oldest first
                        </button>

                        <button type="button" class="menu-action" data-sort="status">
                            Status
                        </button>

                        <button type="button" class="menu-action" data-sort="location">
                            Location
                        </button>

                    </div>

                </div>

            </div>

        </div>

        

    </header>


    <section class="card">
        <h2>Staff Dashboard</h2>

        <p class="subtitle">
            Welcome, <?= h((string)($_SESSION['staff_username'] ?? 'Staff')) ?>.
            Your role:
            <?= $isAdminUser ? 'Admin' : 'Staff' ?>
        </p>

    </section>

    <section class="card">
        <h2>Submitted Reports</h2>

        <p class="subtitle">
            Total reports: <?= count($reports) ?>
        </p>

        <?php if (empty($reports)): ?>

            <p class="subtitle">
                No reports have been submitted yet.
            </p>

        <?php else: ?>

            <div class="staff-report-grid">

               <?php foreach ($reports as $report): ?>
                <?php
                $reportId = (string)($report['id'] ?? '');
                $anonymous = !empty($report['anonymous']);
                $status = (string)($report['status'] ?? 'Reviewing');

                $dateTimestamp = strtotime((string)($report['date'] ?? '')) ?: 0;

                $location = (string)($report['room_name'] ?? $report['room'] ?? 'Not specified');
                ?>

                <article
                    class="card staff-report-card"
                    data-date="<?= $dateTimestamp ?>"
                    data-status="<?= h($status) ?>"
                    data-location="<?= h($location) ?>"
                >

                    <h3>
                        <?= h((string)($report['problem'] ?? 'Campus issue')) ?>
                    </h3>

                    <p>
                        <strong>Room:</strong>
                        <?= h((string)($report['room_name'] ?? $report['room'] ?? 'Not specified')) ?>
                    </p>

                    <p>
                        <strong>Priority:</strong>
                        <?= h((string)($report['priority'] ?? 'Not specified')) ?>
                    </p>

                    <p>
                        <strong>Description:</strong><br>
                        <?= nl2br(h((string)($report['description'] ?? ''))) ?>
                    </p>

                    <p>
                        <strong>Date:</strong>
                        <?= h((string)($report['date'] ?? 'Not specified')) ?>
                    </p>

                    <p>
                        <strong>Student email:</strong>

                        <?php if ($isAdminUser): ?>

                            <?= h((string)($report['email'] ?? 'Not provided')) ?>

                            <?php if ($anonymous): ?>
                                <span>(Anonymous submission)</span>
                            <?php endif; ?>

                        <?php elseif ($anonymous): ?>

                            <span>Anonymous — email hidden from staff</span>

                        <?php else: ?>

                            <?= h((string)($report['email'] ?? 'Not provided')) ?>

                        <?php endif; ?>
                    </p>

                    <?php if (!empty($report['photo'])): ?>
                        <div class="staff-report-photo">
                            <strong>Attached photo:</strong>
                            <img
                                src="<?= h((string)$report['photo']) ?>"
                                alt="Attached report photo"
                            >
                        </div>
                    <?php endif; ?>


                    <p>
                        <strong>Current status:</strong>
                        <?= h($status) ?>
                    </p>

                    <form method="post" action="index.php">

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= h($_SESSION['csrf_token']) ?>"
                        >

                        <input
                            type="hidden"
                            name="action"
                            value="update_status"
                        >

                        <input
                            type="hidden"
                            name="report_id"
                            value="<?= h($reportId) ?>"
                        >

                        <div class="field">
                            <label for="status-<?= h($reportId) ?>">
                                Update status
                            </label>

                            <select
                                id="status-<?= h($reportId) ?>"
                                name="status"
                            >
                                <?php
                                $statuses = [
                                    'Reviewing',
                                    'Commencing Work',
                                    'Repaired',
                                ];
                                ?>

                                <?php foreach ($statuses as $option): ?>
                                    <option
                                        value="<?= h($option) ?>"
                                        <?= $status === $option ? 'selected' : '' ?>
                                    >
                                        <?= h($option) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <button type="submit" class="submit-btn">
                            Update Status
                        </button>

                    </form>

                </article>

            <?php endforeach; ?>
            </div>
        <?php endif; ?>

    </section>

    <a class="back-link" href="../index.php">
        ← Back to student page
    </a>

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
        </section>
    </div>

</main>
<script src="../js/script.js"></script>
</body>
</html>
