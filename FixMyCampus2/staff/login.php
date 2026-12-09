<?php
declare(strict_types=1);

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../functions.php';
require_once __DIR__ . '/../auth.php';

if (hasStaffAccess()) {
    header('Location: index.php');
    exit;
}

// TEMPORARY LOCAL DEMO ACCOUNTS.
// Replace with database authentication later.
$accounts = [
    'staffdemo' => [
        'password_hash' => password_hash(
            'CampusDemo2026!',
            PASSWORD_DEFAULT
        ),
        'role' => 'staff',
    ],
    'admindemo' => [
        'password_hash' => password_hash(
            'AdminDemo2026!',
            PASSWORD_DEFAULT
        ),
        'role' => 'admin',
    ],
];

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = (string)($_POST['csrf_token'] ?? '');
    $username = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        $error = 'Your session expired. Refresh the page and try again.';
    } elseif (
        isset($accounts[$username]) &&
        password_verify(
            $password,
            $accounts[$username]['password_hash']
        )
    ) {
        session_regenerate_id(true);

        $_SESSION['staff_logged_in'] = true;
        $_SESSION['staff_username'] = $username;
        $_SESSION['staff_role'] = $accounts[$username]['role'];

        header('Location: index.php');
        exit;
    } else {
        $error = 'Incorrect staff username or password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#ed7926">
    <title>Staff Log In | Fix My Campus</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
<main class="container">
    <header class="header compact-header">
        <a class="brand" href="../index.php">Fix My Campus</a>
        <p class="eyebrow">ATU Galway City · Dublin Road</p>
        <p class="header-subtitle">Staff access</p>
    </header>

    <section class="card">
        <h2>Staff Log In</h2>
        <p class="subtitle">
            Sign in to view and manage submitted campus reports.
        </p>

        <?php if ($error !== ''): ?>
            <div class="message error" role="alert">
                <?= h($error) ?>
            </div>
        <?php endif; ?>

        <form method="post" action="login.php">
            <input
                type="hidden"
                name="csrf_token"
                value="<?= h($_SESSION['csrf_token']) ?>"
            >

            <div class="field">
                <label for="username">Username</label>
                <input
                    type="text"
                    id="username"
                    name="username"
                    autocomplete="username"
                    required
                >
            </div>

            <div class="field">
                <label for="password">Password</label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    autocomplete="current-password"
                    required
                >
            </div>

            <button type="submit" class="submit-btn">Log In</button>
        </form>

        <a class="back-link" href="../index.php">
            ← Back to reports
        </a>
    </section>
</main>
</body>
</html>

