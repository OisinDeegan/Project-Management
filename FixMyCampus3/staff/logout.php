<?php
declare(strict_types=1);

require_once __DIR__ . '/../config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = (string)($_POST['csrf_token'] ?? '');

    if (
        isset($_SESSION['csrf_token']) &&
        hash_equals($_SESSION['csrf_token'], $token)
    ) {
        unset(
            $_SESSION['staff_logged_in'],
            $_SESSION['staff_username'],
            $_SESSION['staff_role']
        );

        session_regenerate_id(true);
    }
}

header('Location: ../index.php');
exit;
